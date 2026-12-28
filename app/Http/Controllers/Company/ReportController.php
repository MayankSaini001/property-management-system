<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\InventoryBlock;
use App\Models\Payment;
use App\Models\Property;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\Unit;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Bookings that count as sold: not cancelled and not a no-show.
     */
    private const COUNTED = ['confirmed', 'checked_in', 'checked_out'];

    /**
     * The route already needs the reports.view permission. Every query below is limited to the
     * company of the logged-in user.
     */
    public function index(): View
    {
        return view('company.reports.index');
    }

    // ------------------------------------------------------------------ Occupancy

    public function occupancy(Request $request): View|StreamedResponse
    {
        $f = $this->filters($request, 92);
        $data = $f['problems'] ? null : $this->occupancyData($f);

        if ($data && $request->input('export') === 'csv') {
            $rows = $data['rows']->map(function ($row) {
                return [
                    $row['date']->format('Y-m-d'),
                    $row['capacity'],
                    $row['occupied'],
                    number_format($row['occupancy'], 1, '.', ''),
                    $row['arrivals'],
                    $row['departures'],
                    number_format($row['revenue'], 2, '.', ''),
                    number_format($row['adr'], 2, '.', ''),
                    number_format($row['revpar'], 2, '.', ''),
                ];
            });

            return $this->csv($this->fileName('occupancy', $f), [
                'Date', 'Rooms available', 'Rooms occupied', 'Occupancy %', 'Arrivals', 'Departures',
                'Room revenue', 'ADR', 'RevPAR',
            ], $rows);
        }

        return view('company.reports.occupancy', $f + ['data' => $data]);
    }

    private function occupancyData(array $f): array
    {
        $companyId = $f['companyId'];
        $propertyId = $f['selected']?->id;
        $from = $f['from'];
        $to = $f['to'];

        // Rooms that can be sold. A room that is under maintenance or has an owner-use block on a date is not counted for that date.
        $unitIds = Unit::where('company_id', $companyId)
            ->when($propertyId, function ($query) use ($propertyId) {
                $query->where('property_id', $propertyId);
            })
            ->where('status', 'available')
            ->pluck('id');

        $blocks = InventoryBlock::whereIn('unit_id', $unitIds)
            ->whereDate('start_date', '<=', $to->toDateString())
            ->whereDate('end_date', '>=', $from->toDateString())
            ->get(['unit_id', 'start_date', 'end_date']);

        $items = ReservationItem::where('company_id', $companyId)
            ->whereDate('check_in', '<=', $to->toDateString())
            ->whereDate('check_out', '>', $from->toDateString())
            ->whereHas('reservation', function ($reservation) use ($propertyId) {
                $reservation->whereIn('status', self::COUNTED)
                    ->when($propertyId, function ($query) use ($propertyId) {
                        $query->where('property_id', $propertyId);
                    });
            })
            ->get(['check_in', 'check_out']);

        $arrivals = $this->reservationsBy('check_in', $companyId, $propertyId, $from, $to);
        $departures = $this->reservationsBy('check_out', $companyId, $propertyId, $from, $to);

        $revenue = $this->nights($companyId, $propertyId, $from, $to)
            ->selectRaw('reservation_nights.stay_date as d, SUM(reservation_nights.price + reservation_nights.extra_amount) as total')
            ->groupBy('reservation_nights.stay_date')
            ->pluck('total', 'd');

        $rows = collect();

        for ($day = $from->copy(); $day->lte($to); $day->addDay()) {
            $key = $day->toDateString();

            $blocked = $blocks->filter(function ($block) use ($day) {
                return $block->start_date->lte($day) && $block->end_date->gte($day);
            })->pluck('unit_id')->unique()->count();

            $capacity = max(0, $unitIds->count() - $blocked);

            $occupied = $items->filter(function ($item) use ($day) {
                return $item->check_in->lte($day) && $item->check_out->gt($day);
            })->count();

            $money = (float) ($revenue[$key] ?? 0);

            $rows->push([
                'date' => $day->copy(),
                'capacity' => $capacity,
                'occupied' => $occupied,
                'occupancy' => $capacity > 0 ? min(100, $occupied / $capacity * 100) : 0,
                'arrivals' => (int) ($arrivals[$key] ?? 0),
                'departures' => (int) ($departures[$key] ?? 0),
                'revenue' => $money,
                'adr' => $occupied > 0 ? $money / $occupied : 0,
                'revpar' => $capacity > 0 ? $money / $capacity : 0,
            ]);
        }

        $sold = $rows->sum('occupied');
        $available = $rows->sum('capacity');
        $money = $rows->sum('revenue');

        return [
            'rows' => $rows,
            'totals' => [
                'sold' => $sold,
                'available' => $available,
                'occupancy' => $available > 0 ? $sold / $available * 100 : 0,
                'revenue' => $money,
                'adr' => $sold > 0 ? $money / $sold : 0,
                'revpar' => $available > 0 ? $money / $available : 0,
                'arrivals' => $rows->sum('arrivals'),
                'departures' => $rows->sum('departures'),
            ],
        ];
    }

    // ------------------------------------------------------------------ Revenue

    public function revenue(Request $request): View|StreamedResponse
    {
        $f = $this->filters($request, 366);
        $data = $f['problems'] ? null : $this->revenueData($f);

        if ($data && $request->input('export') === 'csv') {
            $rows = $data['daily']->map(function ($row) {
                return [
                    $row->d,
                    $row->nights,
                    number_format((float) $row->room, 2, '.', ''),
                    number_format((float) $row->extra, 2, '.', ''),
                    number_format((float) $row->tax, 2, '.', ''),
                    number_format((float) $row->room + (float) $row->extra + (float) $row->tax, 2, '.', ''),
                ];
            });

            return $this->csv($this->fileName('revenue', $f), [
                'Stay date', 'Room nights', 'Room revenue', 'Extra guests', 'Tax', 'Total',
            ], $rows);
        }

        return view('company.reports.revenue', $f + ['data' => $data]);
    }

    private function revenueData(array $f): array
    {
        $companyId = $f['companyId'];
        $propertyId = $f['selected']?->id;

        $sums = 'COUNT(*) as nights, SUM(reservation_nights.price) as room, SUM(reservation_nights.extra_amount) as extra, SUM(reservation_nights.tax_amount) as tax';

        $daily = $this->nights($companyId, $propertyId, $f['from'], $f['to'])
            ->selectRaw('reservation_nights.stay_date as d, ' . $sums)
            ->groupBy('reservation_nights.stay_date')
            ->orderBy('reservation_nights.stay_date')
            ->get();

        $byProperty = $this->nights($companyId, $propertyId, $f['from'], $f['to'])
            ->join('properties', 'properties.id', '=', 'reservations.property_id')
            ->selectRaw('properties.name as label, ' . $sums)
            ->groupBy('properties.id', 'properties.name')
            ->orderBy('properties.name')
            ->get();

        $bySource = $this->nights($companyId, $propertyId, $f['from'], $f['to'])
            ->selectRaw('reservations.source as label, ' . $sums)
            ->groupBy('reservations.source')
            ->get();

        $byTax = $this->nights($companyId, $propertyId, $f['from'], $f['to'])
            ->where('reservation_nights.tax_amount', '>', 0)
            ->selectRaw("COALESCE(reservation_nights.tax_label, 'Tax') as label, COUNT(*) as nights, SUM(reservation_nights.tax_amount) as tax")
            ->groupBy('reservation_nights.tax_label')
            ->get();

        return [
            'daily' => $daily,
            'byProperty' => $byProperty,
            'bySource' => $bySource,
            'byTax' => $byTax,
            'totals' => [
                'nights' => $daily->sum('nights'),
                'room' => (float) $daily->sum('room'),
                'extra' => (float) $daily->sum('extra'),
                'tax' => (float) $daily->sum('tax'),
            ],
        ];
    }

    // ------------------------------------------------------------------ Payments

    public function payments(Request $request): View|StreamedResponse
    {
        $f = $this->filters($request, 366);
        $data = $f['problems'] ? null : $this->paymentsData($f);

        if ($data && $request->input('export') === 'csv') {
            $rows = $data['daily']->map(function ($row) {
                return [
                    $row->d,
                    number_format((float) $row->received, 2, '.', ''),
                    number_format((float) $row->refunded, 2, '.', ''),
                    number_format((float) $row->received - (float) $row->refunded, 2, '.', ''),
                ];
            });

            return $this->csv($this->fileName('payments', $f), [
                'Date', 'Payments received', 'Refunds', 'Net',
            ], $rows);
        }

        return view('company.reports.payments', $f + ['data' => $data]);
    }

    private function paymentsData(array $f): array
    {
        $companyId = $f['companyId'];
        $propertyId = $f['selected']?->id;

        $entries = function () use ($companyId, $propertyId, $f) {
            return Payment::where('company_id', $companyId)
                ->when($propertyId, function ($query) use ($propertyId) {
                    $query->where('property_id', $propertyId);
                })
                ->whereBetween('paid_on', [$f['from']->toDateString(), $f['to']->toDateString()]);
        };

        $sums = "SUM(CASE WHEN type = 'payment' THEN amount ELSE 0 END) as received, SUM(CASE WHEN type = 'refund' THEN amount ELSE 0 END) as refunded";

        $daily = $entries()->whereNull('voided_at')
            ->selectRaw('paid_on as d, ' . $sums)
            ->groupBy('paid_on')
            ->orderBy('paid_on')
            ->get();

        $byMethod = $entries()->whereNull('voided_at')
            ->selectRaw('method as label, ' . $sums)
            ->groupBy('method')
            ->get();

        $voided = $entries()->whereNotNull('voided_at');

        return [
            'daily' => $daily,
            'byMethod' => $byMethod,
            'voidedCount' => (clone $voided)->count(),
            'voidedAmount' => (float) (clone $voided)->sum('amount'),
            'totals' => [
                'received' => (float) $daily->sum('received'),
                'refunded' => (float) $daily->sum('refunded'),
            ],
        ];
    }

    // ------------------------------------------------------------------ Bookings

    public function bookings(Request $request): View|StreamedResponse
    {
        $f = $this->filters($request, 366);
        $data = $f['problems'] ? null : $this->bookingsData($f, $request->input('export') === 'csv' ? 5000 : 500);

        if ($data && $request->input('export') === 'csv') {
            $rows = $data['reservations']->map(function ($r) {
                return [
                    $this->safe($r->booking_reference),
                    $this->safe($r->guest?->fullName()),
                    $this->safe($r->property?->name),
                    $this->safe($r->items->map(fn ($item) => $item->unit?->name)->filter()->implode(', ')),
                    $r->check_in->format('Y-m-d'),
                    $r->check_out->format('Y-m-d'),
                    $r->nights(),
                    Reservation::sources()[$r->source] ?? $r->source,
                    Reservation::statuses()[$r->status] ?? $r->status,
                    number_format($r->totalCents() / 100, 2, '.', ''),
                    number_format($r->paidCents() / 100, 2, '.', ''),
                    number_format($r->balanceCents() / 100, 2, '.', ''),
                    $r->created_at?->format('Y-m-d'),
                ];
            });

            return $this->csv($this->fileName('bookings', $f), [
                'Reference', 'Guest', 'Property', 'Rooms', 'Check-in', 'Check-out', 'Nights', 'Source',
                'Status', 'Total', 'Paid (net)', 'Balance', 'Booked on',
            ], $rows);
        }

        return view('company.reports.bookings', $f + ['data' => $data]);
    }

    /**
     * Bookings that arrive between the two dates.
     */
    private function bookingsData(array $f, int $limit): array
    {
        $propertyId = $f['selected']?->id;

        $reservations = Reservation::where('company_id', $f['companyId'])
            ->when($propertyId, function ($query) use ($propertyId) {
                $query->where('property_id', $propertyId);
            })
            ->whereBetween('check_in', [$f['from']->toDateString(), $f['to']->toDateString()])
            ->with(['guest', 'property', 'items.unit'])
            ->withSum([
                'payments as paid_total' => function ($payments) {
                    $payments->where('type', 'payment')->whereNull('voided_at');
                },
                'payments as refunded_total' => function ($payments) {
                    $payments->where('type', 'refund')->whereNull('voided_at');
                },
            ], 'amount')
            ->orderBy('check_in')
            ->orderBy('id')
            ->limit($limit)
            ->get();

        $counted = $reservations->filter(function ($r) {
            return in_array($r->status, self::COUNTED, true);
        });

        $cancelled = $reservations->where('status', 'cancelled')->count();
        $noShows = $reservations->where('status', 'no_show')->count();

        $lead = $counted->map(function ($r) {
            return max(0, (int) round($r->created_at->copy()->startOfDay()->diffInDays($r->check_in, false)));
        });

        $stats = [
            'bookings' => $reservations->count(),
            'counted' => $counted->count(),
            'cancelled' => $cancelled,
            'no_shows' => $noShows,
            'cancel_rate' => $reservations->count() > 0 ? $cancelled / $reservations->count() * 100 : 0,
            'room_nights' => $counted->sum(function ($r) {
                return $r->nights() * max(1, $r->items->count());
            }),
            'value' => $counted->sum(fn ($r) => $r->totalCents()) / 100,
            'paid' => $counted->sum(fn ($r) => $r->paidCents()) / 100,
            'balance' => $counted->sum(fn ($r) => $r->balanceCents()) / 100,
            'avg_stay' => $counted->count() > 0 ? $counted->avg(fn ($r) => $r->nights()) : 0,
            'avg_lead' => $lead->count() > 0 ? $lead->avg() : 0,
        ];

        $bySource = $reservations->groupBy('source')->map(function ($group, $source) {
            $sold = $group->filter(fn ($r) => in_array($r->status, self::COUNTED, true));

            return [
                'label' => Reservation::sources()[$source] ?? $source,
                'count' => $group->count(),
                'value' => $sold->sum(fn ($r) => $r->totalCents()) / 100,
            ];
        })->values();

        return [
            'reservations' => $reservations,
            'stats' => $stats,
            'bySource' => $bySource,
            'limited' => $reservations->count() >= $limit,
            'limit' => $limit,
        ];
    }

    // ------------------------------------------------------------------ Helpers

    /**
     * The filters of every report: property, from and to. Also finds the problems, for example
     * a date range that is too long or properties that use different currencies.
     */
    private function filters(Request $request, int $maxDays): array
    {
        $companyId = $request->user()->company_id;

        $properties = Property::where('company_id', $companyId)->orderBy('name')->get();
        $selected = $properties->firstWhere('id', (int) $request->input('property_id'));

        $timezone = $selected?->timezone ?? $properties->first()?->timezone ?? config('app.timezone');
        $today = Carbon::parse(now($timezone)->toDateString())->startOfDay();

        $from = $this->date($request->input('from'), $today->copy()->startOfMonth());
        $to = $this->date($request->input('to'), $today->copy()->endOfMonth()->startOfDay());

        $errors = [];

        if ($properties->isEmpty()) {
            $errors[] = 'Add a property first.';
        }

        if ($to->lt($from)) {
            $errors[] = 'The "to" date must be on or after the "from" date.';
        } elseif ($from->diffInDays($to) + 1 > $maxDays) {
            $errors[] = 'Please choose a period of up to ' . $maxDays . ' days.';
        }

        // Money of different currencies cannot be added together.
        $currencies = ($selected ? collect([$selected->currency]) : $properties->pluck('currency'))->unique()->values();
        $currency = $currencies->count() === 1 ? $currencies->first() : null;

        if ($currencies->count() > 1) {
            $errors[] = 'Your properties use different currencies (' . $currencies->implode(', ') . '). Choose one property to see exact totals.';
        }

        return [
            'companyId' => $companyId,
            'properties' => $properties,
            'selected' => $selected,
            'today' => $today,
            'from' => $from,
            'to' => $to,
            'currency' => $currency,
            'problems' => $errors,
        ];
    }

    private function date($value, Carbon $default): Carbon
    {
        try {
            return $value ? Carbon::parse($value)->startOfDay() : $default;
        } catch (\Throwable $e) {
            return $default;
        }
    }

    /**
     * The saved nights of the sold bookings (not cancelled, not no-show) of the company.
     */
    private function nights(int $companyId, ?int $propertyId, Carbon $from, Carbon $to)
    {
        return DB::table('reservation_nights')
            ->join('reservations', 'reservations.id', '=', 'reservation_nights.reservation_id')
            ->where('reservation_nights.company_id', $companyId)
            ->whereNull('reservations.deleted_at')
            ->whereIn('reservations.status', self::COUNTED)
            ->when($propertyId, function ($query) use ($propertyId) {
                $query->where('reservations.property_id', $propertyId);
            })
            ->whereBetween('reservation_nights.stay_date', [$from->toDateString(), $to->toDateString()]);
    }

    /**
     * Number of sold bookings per check-in or check-out date.
     */
    private function reservationsBy(string $column, int $companyId, ?int $propertyId, Carbon $from, Carbon $to)
    {
        return Reservation::where('company_id', $companyId)
            ->whereIn('status', self::COUNTED)
            ->when($propertyId, function ($query) use ($propertyId) {
                $query->where('property_id', $propertyId);
            })
            ->whereBetween($column, [$from->toDateString(), $to->toDateString()])
            ->selectRaw($column . ' as d, COUNT(*) as c')
            ->groupBy($column)
            ->pluck('c', 'd');
    }

    private function fileName(string $report, array $f): string
    {
        return 'pms-' . $report . '-' . $f['from']->format('Ymd') . '-' . $f['to']->format('Ymd') . '.csv';
    }

    private function csv(string $name, array $headers, iterable $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');

            // A byte order mark, so that Excel opens the file with the right letters.
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);

            foreach ($rows as $row) {
                fputcsv($out, $row);
            }

            fclose($out);
        }, $name, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * A text that starts with = + - or @ could be taken as a formula by Excel. A quote in front makes it plain text.
     */
    private function safe(?string $value): string
    {
        $value = (string) $value;

        return preg_match('/^[=+\-@\t\r]/', $value) ? "'" . $value : $value;
    }
}