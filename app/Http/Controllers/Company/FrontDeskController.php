<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\Reservation;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class FrontDeskController extends Controller
{
    private const TABS = ['arrivals', 'departures', 'in_house'];

    /**
     * Front desk: the arrivals and departures of a day and the guests who are in the house now.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Reservation::class);

        $companyId = $request->user()->company_id;

        $properties = Property::where('company_id', $companyId)->orderBy('name')->get();

        // An empty property filter shows all the properties of the company.
        $selected = $properties->firstWhere('id', (int) $request->input('property_id'));
        $propertyId = $selected?->id;

        $timezone = $selected?->timezone
            ?? $properties->first()?->timezone
            ?? config('app.timezone');

        $todayString = now($timezone)->toDateString();
        $today = Carbon::parse($todayString)->startOfDay();

        try {
            $date = Carbon::parse($request->input('date', $todayString))->startOfDay();
        } catch (\Throwable $e) {
            $date = $today->copy();
        }

        $dateString = $date->toDateString();

        $tab = in_array($request->input('tab'), self::TABS, true) ? $request->input('tab') : 'arrivals';

        $base = function () use ($companyId, $propertyId) {
            return Reservation::where('company_id', $companyId)
                ->when($propertyId, function ($query) use ($propertyId) {
                    $query->where('property_id', $propertyId);
                });
        };

        // Cancelled and no-show bookings are not expected at the desk.
        $arrivalStatuses = ['confirmed', 'checked_in', 'checked_out'];
        $departureStatuses = ['checked_in', 'checked_out'];

        $counts = [
            'arrivals_total' => $base()->whereIn('status', $arrivalStatuses)->whereDate('check_in', $dateString)->count(),
            'arrivals_pending' => $base()->where('status', 'confirmed')->whereDate('check_in', $dateString)->count(),
            'departures_total' => $base()->whereIn('status', $departureStatuses)->whereDate('check_out', $dateString)->count(),
            'departures_pending' => $base()->where('status', 'checked_in')->whereDate('check_out', $dateString)->count(),
            'in_house' => $base()->where('status', 'checked_in')->count(),
            'in_house_guests' => (int) $base()->where('status', 'checked_in')
                ->selectRaw('COALESCE(SUM(adults + children), 0) as total')
                ->value('total'),
        ];

        $sums = [
            'payments as paid_total' => function ($payments) {
                $payments->where('type', 'payment')->whereNull('voided_at');
            },
            'payments as refunded_total' => function ($payments) {
                $payments->where('type', 'refund')->whereNull('voided_at');
            },
        ];

        $query = $base()
            ->with(['guest', 'property', 'items.unit'])
            ->withSum($sums, 'amount');

        if ($tab === 'arrivals') {
            $query->whereIn('status', $arrivalStatuses)->whereDate('check_in', $dateString)->orderBy('id');
        } elseif ($tab === 'departures') {
            $query->whereIn('status', $departureStatuses)->whereDate('check_out', $dateString)->orderBy('id');
        } else {
            $query->where('status', 'checked_in')->orderBy('check_out')->orderBy('id');
        }

        $reservations = $query->limit(200)->get();

        // Balance still to collect from the guests who are in the house.
        $inHouseBalanceCents = $base()
            ->where('status', 'checked_in')
            ->withSum($sums, 'amount')
            ->get()
            ->sum(function ($reservation) {
                return $reservation->balanceCents();
            });

        return view('company.front-desk.index', compact(
            'properties',
            'selected',
            'today',
            'date',
            'tab',
            'counts',
            'reservations',
            'inHouseBalanceCents'
        ));
    }
}
