<?php

namespace App\Services;

use App\Models\RatePlan;
use App\Models\RatePlanPrice;
use App\Models\RatePlanRestriction;
use App\Models\RatePlanSeason;
use App\Models\Unit;
use Carbon\Carbon;

class PricingService
{
    /**
     * Price of one hotel room or villa unit for a stay, with a rate plan.
     * Returns null when the plan has no price for it.
     */
    public function quote(RatePlan $ratePlan, Unit $unit, $checkIn, $checkOut): ?array
    {
        $isHotel = $ratePlan->property->type === 'hotel';

        // Hotels are priced per room type, villas per unit.
        $column = $isHotel ? 'room_type_id' : 'unit_id';
        $targetId = $isHotel ? $unit->room_type_id : $unit->id;

        if (! $targetId) {
            return null;
        }

        return $this->quoteForTarget($ratePlan, $column, (int) $targetId, $checkIn, $checkOut);
    }

    /**
     * Price of several rooms / units for the same stay.
     *
     * Units without a price in the plan are returned in "missing".
     * Units that the restrictions of the plan do not allow for this stay (minimum stay,
     * closed to arrival, stop sell...) are returned in "restricted" with the reasons.
     */
    public function quoteForUnits(RatePlan $ratePlan, $units, $checkIn, $checkOut): array
    {
        $quotes = [];
        $missing = [];
        $restricted = [];
        $cents = 0;

        foreach ($units as $unit) {
            $quote = $this->quote($ratePlan, $unit, $checkIn, $checkOut);

            if ($quote === null) {
                $missing[] = $unit;

                continue;
            }

            $violations = $this->restrictionViolations($ratePlan, $unit, $checkIn, $checkOut);

            if (! empty($violations)) {
                $restricted[$unit->id] = ['unit' => $unit, 'reasons' => $violations];

                continue;
            }

            $quotes[$unit->id] = $quote;
            $cents += $quote['cents'];
        }

        return [
            'quotes' => $quotes,
            'missing' => $missing,
            'restricted' => $restricted,
            'cents' => $cents,
            'total' => number_format($cents / 100, 2, '.', ''),
        ];
    }

    /**
     * The reasons why the restrictions of a rate plan do not allow a stay for a room or unit.
     * An empty list means the stay is allowed.
     */
    public function restrictionViolations(RatePlan $ratePlan, Unit $unit, $checkIn, $checkOut): array
    {
        $isHotel = $ratePlan->property->type === 'hotel';

        $column = $isHotel ? 'room_type_id' : 'unit_id';
        $targetId = $isHotel ? $unit->room_type_id : $unit->id;

        return $this->restrictionViolationsForTarget($ratePlan, $column, $targetId ? (int) $targetId : null, $checkIn, $checkOut);
    }

    /**
     * The same check for a room type (room_type_id) or a villa unit (unit_id).
     *
     * A restriction that has no room type or unit applies to the whole rate plan.
     * Rules follow the usual hotel practice:
     * - stop sell blocks every night inside the dates,
     * - closed to arrival looks at the check-in date and closed to departure at the check-out date,
     * - minimum and maximum stay look at the check-in date.
     */
    public function restrictionViolationsForTarget(RatePlan $ratePlan, string $column, ?int $targetId, $checkIn, $checkOut): array
    {
        $arrival = Carbon::parse($checkIn)->startOfDay();
        $departure = Carbon::parse($checkOut)->startOfDay();
        $lastNight = $departure->copy()->subDay();
        $nights = (int) round($arrival->diffInDays($departure));

        $restrictions = RatePlanRestriction::where('rate_plan_id', $ratePlan->id)
            ->whereDate('start_date', '<=', $departure->toDateString())
            ->whereDate('end_date', '>=', $arrival->toDateString())
            ->where(function ($query) use ($column, $targetId) {
                $query->where(function ($all) {
                    $all->whereNull('room_type_id')->whereNull('unit_id');
                });

                if ($targetId !== null) {
                    $query->orWhere($column, $targetId);
                }
            })
            ->get();

        $violations = [];

        foreach ($restrictions as $restriction) {
            $label = $restriction->name ? ' (' . $restriction->name . ')' : '';

            $coversArrival = $restriction->start_date->lte($arrival) && $restriction->end_date->gte($arrival);
            $coversDeparture = $restriction->start_date->lte($departure) && $restriction->end_date->gte($departure);
            $coversNight = $restriction->start_date->lte($lastNight) && $restriction->end_date->gte($arrival);

            if ($restriction->stop_sell && $coversNight) {
                $violations[] = 'Stop sell' . $label . ': not sold for these dates.';
            }

            if ($restriction->closed_to_arrival && $coversArrival) {
                $violations[] = 'Closed to arrival on ' . $arrival->format('d M') . $label . '.';
            }

            if ($restriction->closed_to_departure && $coversDeparture) {
                $violations[] = 'Closed to departure on ' . $departure->format('d M') . $label . '.';
            }

            if ($restriction->min_stay && $coversArrival && $nights < $restriction->min_stay) {
                $violations[] = 'Minimum stay is ' . $restriction->min_stay . ' nights' . $label . '.';
            }

            if ($restriction->max_stay && $coversArrival && $nights > $restriction->max_stay) {
                $violations[] = 'Maximum stay is ' . $restriction->max_stay . ' nights' . $label . '.';
            }
        }

        return array_values(array_unique($violations));
    }

    /**
     * Price of one room type (room_type_id) or villa unit (unit_id) for a stay.
     *
     * The stay covers the nights from check-in to the day before check-out.
     * For every night the price is taken from the season that covers the night, if the
     * season has a price for this target. Otherwise the base price is used.
     * Friday and Saturday nights use the weekend price (see RatePlan::WEEKEND_DAYS).
     *
     * Money is added in minor units (paise / cents) so no rounding error can happen.
     */
    public function quoteForTarget(RatePlan $ratePlan, string $column, int $targetId, $checkIn, $checkOut): ?array
    {
        $start = Carbon::parse($checkIn)->startOfDay();
        $end = Carbon::parse($checkOut)->startOfDay();

        if ($end->lte($start) || $start->diffInDays($end) > 366) {
            return null;
        }

        $base = RatePlanPrice::where('rate_plan_id', $ratePlan->id)
            ->where($column, $targetId)
            ->first();

        if (! $base) {
            return null;
        }

        // Seasons that touch the nights of the stay and have a price for this target.
        $seasons = RatePlanSeason::where('rate_plan_id', $ratePlan->id)
            ->whereDate('start_date', '<', $end->toDateString())
            ->whereDate('end_date', '>=', $start->toDateString())
            ->with([
                'prices' => function ($prices) use ($column, $targetId) {
                    $prices->where($column, $targetId);
                },
            ])
            ->get()
            ->filter(function ($season) {
                return $season->prices->isNotEmpty();
            });

        $nights = [];
        $cents = 0;

        for ($day = $start->copy(); $day->lt($end); $day->addDay()) {
            $weekend = in_array($day->dayOfWeek, RatePlan::WEEKEND_DAYS, true);

            $season = $seasons->first(function ($candidate) use ($day) {
                return $candidate->start_date->lte($day) && $candidate->end_date->gte($day);
            });

            $row = $season ? $season->prices->first() : $base;
            $price = $weekend ? $row->weekend_price : $row->weekday_price;
            $amount = (int) round(((float) $price) * 100);

            $cents += $amount;

            $nights[] = [
                'date' => $day->copy(),
                'type' => $weekend ? 'weekend' : 'weekday',
                'season' => $season?->name,
                'price' => number_format($amount / 100, 2, '.', ''),
            ];
        }

        return [
            'nights' => $nights,
            'count' => count($nights),
            'total' => number_format($cents / 100, 2, '.', ''),
            'cents' => $cents,
        ];
    }
}
