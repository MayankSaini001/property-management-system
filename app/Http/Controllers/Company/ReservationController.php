<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Guest;
use App\Models\Property;
use App\Models\RatePlan;
use App\Models\Reservation;
use App\Models\ReservationItem;
use App\Models\ReservationNight;
use App\Models\Unit;
use App\Services\AvailabilityService;
use App\Services\PricingService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ReservationController extends Controller
{
    private const MAX_NIGHTS = 60;

    public function __construct(
        private AvailabilityService $availability,
        private PricingService $pricing
    ) {
    }

    /**
     * List reservations of the logged-in Company Admin's company, with live search and filters.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Reservation::class);

        $companyId = $request->user()->company_id;

        $reservations = Reservation::where('company_id', $companyId)
            ->with(['guest', 'property', 'items.unit'])
            ->withSum([
                'payments as paid_total' => function ($payments) {
                    $payments->where('type', 'payment')->whereNull('voided_at');
                },
                'payments as refunded_total' => function ($payments) {
                    $payments->where('type', 'refund')->whereNull('voided_at');
                },
            ], 'amount')
            ->when($request->filled('q'), function ($query) use ($request) {
                $term = '%' . trim($request->input('q')) . '%';

                $query->where(function ($inner) use ($term) {
                    $inner->where('booking_reference', 'like', $term)
                        ->orWhereHas('guest', function ($guest) use ($term) {
                            $guest->where('first_name', 'like', $term)
                                ->orWhere('last_name', 'like', $term)
                                ->orWhereRaw("CONCAT(first_name, ' ', last_name) like ?", [$term])
                                ->orWhere('phone', 'like', $term)
                                ->orWhere('email', 'like', $term);
                        });
                });
            })
            ->when(
                $request->filled('status') && array_key_exists($request->input('status'), Reservation::statuses()),
                function ($query) use ($request) {
                    $query->where('status', $request->input('status'));
                }
            )
            ->when($request->filled('property_id'), function ($query) use ($request) {
                $query->where('property_id', (int) $request->input('property_id'));
            })
            ->orderByDesc('check_in')
            ->orderByDesc('id')
            ->paginate(12)
            ->withQueryString();

        $properties = Property::where('company_id', $companyId)->orderBy('name')->get();

        $today = now()->toDateString();

        // Summary numbers for the cards (not affected by the filters).
        $stats = [
            'total' => Reservation::where('company_id', $companyId)->count(),
            'upcoming' => Reservation::where('company_id', $companyId)
                ->where('status', 'confirmed')
                ->whereDate('check_in', '>=', $today)
                ->count(),
            'in_house' => Reservation::where('company_id', $companyId)->where('status', 'checked_in')->count(),
            'cancelled' => Reservation::where('company_id', $companyId)->where('status', 'cancelled')->count(),
        ];

        return view('company.reservations.index', compact('reservations', 'properties', 'stats'));
    }

    /**
     * Show the New Reservation page: search form, then the available rooms to book.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', Reservation::class);

        $companyId = $request->user()->company_id;

        $properties = $request->user()
            ->company
            ->properties()
            ->where('status', 'active')
            ->orderBy('name')
            ->get();

        $guests = Guest::where('company_id', $companyId)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->limit(500)
            ->get();

        // Active rate plans of the active properties (the page shows the ones of the chosen property).
        $ratePlans = RatePlan::with('property')
            ->where('company_id', $companyId)
            ->where('status', 'active')
            ->whereIn('property_id', $properties->pluck('id'))
            ->orderBy('property_id')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        $submitted = $request->filled('property_id')
            || $request->filled('check_in')
            || $request->filled('check_out');

        $search = null;
        $searchErrors = [];
        $ratePlan = null;
        $quotes = [];
        $restricted = [];

        if ($submitted) {
            $property = $properties->firstWhere('id', (int) $request->input('property_id'));
            $today = now($property?->timezone ?? config('app.timezone'))->toDateString();

            $validator = Validator::make($request->all(), [
                'property_id' => ['required', Rule::in($properties->pluck('id')->all())],
                'rate_plan_id' => ['nullable', 'integer'],
                'check_in' => ['required', 'date', 'after_or_equal:' . $today],
                'check_out' => ['required', 'date', 'after:check_in'],
                'adults' => ['required', 'integer', 'min:1', 'max:20'],
                'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            ]);

            $validator->after(function ($validator) use ($request) {
                if ($validator->errors()->isEmpty()) {
                    $nights = Carbon::parse($request->input('check_in'))
                        ->diffInDays(Carbon::parse($request->input('check_out')));

                    if ($nights > self::MAX_NIGHTS) {
                        $validator->errors()->add('check_out', 'A reservation can be for up to ' . self::MAX_NIGHTS . ' nights.');
                    }
                }
            });

            if ($validator->fails()) {
                $searchErrors = $validator->errors()->all();
            } else {
                $search = $this->availability->search(
                    $property,
                    $request->input('check_in'),
                    $request->input('check_out'),
                    (int) $request->input('adults'),
                    (int) $request->input('children', 0)
                );

                // The chosen rate plan of this property, or its default plan.
                $ratePlan = $this->resolveRatePlan($ratePlans, $property->id, $request->input('rate_plan_id'));

                if ($ratePlan) {
                    $pricing = $this->pricing->quoteForUnits(
                        $ratePlan,
                        $search['available'],
                        $request->input('check_in'),
                        $request->input('check_out'),
                        (int) $request->input('adults'),
                        (int) $request->input('children', 0)
                    );

                    $quotes = $pricing['quotes'];
                    $restricted = $pricing['restricted'];
                }
            }
        }

        return view('company.reservations.create', compact(
            'properties',
            'guests',
            'ratePlans',
            'ratePlan',
            'quotes',
            'restricted',
            'search',
            'searchErrors',
            'submitted'
        ));
    }

    /**
     * Save a new reservation.
     *
     * The selected rooms are locked inside a database transaction and checked again,
     * so two people can never book the same room for overlapping dates.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Reservation::class);

        $companyId = $request->user()->company_id;

        $properties = $request->user()
            ->company
            ->properties()
            ->where('status', 'active')
            ->get();

        $property = $properties->firstWhere('id', (int) $request->input('property_id'));
        $today = now($property?->timezone ?? config('app.timezone'))->toDateString();

        $validated = $request->validate([
            'property_id' => ['required', Rule::in($properties->pluck('id')->all())],
            'guest_id' => [
                'required',
                Rule::exists('guests', 'id')
                    ->where('company_id', $companyId)
                    ->whereNull('deleted_at'),
            ],
            'rate_plan_id' => [
                'required',
                Rule::exists('rate_plans', 'id')
                    ->where('company_id', $companyId)
                    ->where('property_id', $request->input('property_id'))
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
            'check_in' => ['required', 'date', 'after_or_equal:' . $today],
            'check_out' => ['required', 'date', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'unit_ids' => ['required', 'array', 'min:1', 'max:10'],
            'unit_ids.*' => ['integer', 'distinct'],
            'source' => ['required', Rule::in(array_keys(Reservation::sources()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'unit_ids.required' => 'Please select at least one room or unit.',
            'unit_ids.min' => 'Please select at least one room or unit.',
            'rate_plan_id.required' => 'Please select a rate plan.',
            'rate_plan_id.exists' => 'The selected rate plan is not available for this property.',
        ]);

        $checkIn = $validated['check_in'];
        $checkOut = $validated['check_out'];
        $adults = (int) $validated['adults'];
        $children = (int) ($validated['children'] ?? 0);
        $unitIds = array_map('intval', $validated['unit_ids']);

        if (Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut)) > self::MAX_NIGHTS) {
            throw ValidationException::withMessages([
                'check_out' => 'A reservation can be for up to ' . self::MAX_NIGHTS . ' nights.',
            ]);
        }

        $reservation = DB::transaction(function () use (
            $request, $property, $validated, $checkIn, $checkOut, $adults, $children, $unitIds
        ) {
            // 1. Lock the selected rooms, always in the same order, so parallel bookings wait for each other.
            $units = Unit::where('property_id', $property->id)
                ->whereIn('id', $unitIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($units->count() !== count($unitIds)) {
                throw ValidationException::withMessages([
                    'unit_ids' => 'Some of the selected rooms are not valid for this property.',
                ]);
            }

            // 2. Check every room again with the latest data, now that it is locked.
            foreach ($units as $unit) {
                $stillFree = $this->availability
                    ->availableQuery($property, $checkIn, $checkOut, $adults, $children)
                    ->whereKey($unit->id)
                    ->exists();

                if (! $stillFree) {
                    throw ValidationException::withMessages([
                        'unit_ids' => 'Room ' . $unit->name . ' is no longer available for these dates. Please search again.',
                    ]);
                }
            }

            // 3. Work out the price of every room from the rate plan, with the latest prices.
            $ratePlan = RatePlan::with('property')->find($validated['rate_plan_id']);

            $pricing = $this->pricing->quoteForUnits($ratePlan, $units, $checkIn, $checkOut, $adults, $children);

            if (! empty($pricing['missing'])) {
                $names = collect($pricing['missing'])->pluck('name')->implode(', ');

                throw ValidationException::withMessages([
                    'unit_ids' => 'No price is set in this rate plan for: ' . $names . '.',
                ]);
            }

            if (! empty($pricing['restricted'])) {
                $reasons = collect($pricing['restricted'])->map(function ($row) {
                    return $row['unit']->name . ' - ' . implode(' ', $row['reasons']);
                })->implode('; ');

                throw ValidationException::withMessages([
                    'unit_ids' => 'This rate plan does not allow this stay: ' . $reasons,
                ]);
            }

            // 4. Save the reservation and its rooms.
            // company_id, property and created_by come from the server, never from the form.
            $reservation = Reservation::create([
                'company_id' => $property->company_id,
                'property_id' => $property->id,
                'guest_id' => $validated['guest_id'],
                'rate_plan_id' => $ratePlan->id,
                'booking_reference' => $this->makeReference(),
                'status' => 'confirmed',
                'source' => $validated['source'],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'adults' => $adults * $units->count(),
                'children' => $children * $units->count(),
                'currency' => $property->currency,
                'subtotal_amount' => $pricing['subtotal'],
                'tax_amount' => $pricing['tax'],
                'total_amount' => $pricing['total'],
                'notes' => $validated['notes'] ?? null,
                'created_by' => $request->user()->id,
            ]);

            foreach ($units as $unit) {
                $quote = $pricing['quotes'][$unit->id];

                $item = ReservationItem::create([
                    'company_id' => $property->company_id,
                    'reservation_id' => $reservation->id,
                    'unit_id' => $unit->id,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'adults' => $adults,
                    'children' => $children,
                    'total_amount' => $quote['total'],
                ]);

                // The price of every night is saved with the booking, so later price changes never change it.
                $nightRows = [];

                foreach ($quote['nights'] as $night) {
                    $nightRows[] = [
                        'company_id' => $property->company_id,
                        'reservation_id' => $reservation->id,
                        'reservation_item_id' => $item->id,
                        'unit_id' => $unit->id,
                        'stay_date' => $night['date']->toDateString(),
                        'price' => $night['price'],
                        'price_type' => $night['type'],
                        'season_name' => $night['season'],
                        'extra_amount' => $night['extra'],
                        'tax_amount' => $night['tax'],
                        'tax_label' => $night['tax_label'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                ReservationNight::insert($nightRows);
            }

            $reservation->statusHistories()->create([
                'company_id' => $property->company_id,
                'old_status' => null,
                'new_status' => 'confirmed',
                'note' => 'Reservation created',
                'changed_by' => $request->user()->id,
            ]);

            return $reservation;
        });

        return redirect()
            ->route('company.reservations.show', $reservation)
            ->with('success', 'Reservation ' . $reservation->booking_reference . ' created successfully.');
    }

    /**
     * Show one reservation.
     */
    public function show(Reservation $reservation): View
    {
        Gate::authorize('view', $reservation);

        $reservation->load([
            'guest',
            'property',
            'creator',
            'ratePlan',
            'items.unit.roomType',
            'items.nights',
            'statusHistories.user',
            'payments.creator',
            'payments.voider',
        ]);

        return view('company.reservations.show', compact('reservation'));
    }

    /**
     * Show the Edit Reservation page.
     * A confirmed booking can be changed fully, a checked-in booking only gets a new check-out date.
     */
    public function edit(Request $request, Reservation $reservation): View|RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $mode = $reservation->editMode();

        if (! $mode) {
            return redirect()
                ->route('company.reservations.show', $reservation)
                ->withErrors(['status' => 'Only a confirmed or checked-in reservation can be edited.']);
        }

        $reservation->load(['property', 'ratePlan', 'guest', 'items.unit.roomType']);

        $property = $reservation->property;
        $first = $reservation->items->first();
        $today = now($property->timezone ?? config('app.timezone'))->toDateString();

        $currentUnitIds = $reservation->items->pluck('unit_id')->map(fn ($id) => (int) $id)->all();

        // What the page shows: the new search values, or the booking as it is now.
        $checkIn = $mode === 'extend'
            ? $reservation->check_in->toDateString()
            : (string) $request->input('check_in', $reservation->check_in->toDateString());
        $checkOut = (string) $request->input('check_out', $reservation->check_out->toDateString());
        $adults = $mode === 'extend' ? (int) $first->adults : (int) $request->input('adults', $first->adults);
        $children = $mode === 'extend' ? (int) $first->children : (int) $request->input('children', $first->children);

        $validator = Validator::make([
            'check_in' => $checkIn,
            'check_out' => $checkOut,
            'adults' => $adults,
            'children' => $children,
        ], [
            'check_in' => $mode === 'full' ? ['required', 'date', 'after_or_equal:' . $today] : ['required', 'date'],
            'check_out' => $mode === 'extend'
                ? ['required', 'date', 'after:check_in', 'after:' . $today]
                : ['required', 'date', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['required', 'integer', 'min:0', 'max:20'],
        ]);

        $validator->after(function ($validator) use ($checkIn, $checkOut) {
            if ($validator->errors()->isEmpty()
                && Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut)) > self::MAX_NIGHTS) {
                $validator->errors()->add('check_out', 'A reservation can be for up to ' . self::MAX_NIGHTS . ' nights.');
            }
        });

        $ratePlans = RatePlan::with('property')
            ->where('company_id', $reservation->company_id)
            ->where('property_id', $property->id)
            ->where('status', 'active')
            ->orderByDesc('is_default')
            ->orderBy('name')
            ->get();

        // The chosen plan, else the plan of the booking, else the default plan of the property.
        $ratePlan = $ratePlans->firstWhere('id', (int) $request->input('rate_plan_id'))
            ?? $ratePlans->firstWhere('id', $reservation->rate_plan_id)
            ?? $ratePlans->firstWhere('is_default', true)
            ?? $ratePlans->first();

        $search = null;
        $searchErrors = [];
        $quotes = [];
        $restricted = [];
        $unavailableCurrent = collect();

        if ($validator->fails()) {
            $searchErrors = $validator->errors()->all();
        } else {
            // The booking itself is skipped, so its own rooms and dates are free for the new search.
            $search = $this->availability->search($property, $checkIn, $checkOut, $adults, $children, $reservation->id);

            if ($ratePlan) {
                $pricing = $this->pricing->quoteForUnits($ratePlan, $search['available'], $checkIn, $checkOut, $adults, $children);

                $quotes = $pricing['quotes'];
                $restricted = $pricing['restricted'];
            }

            // Rooms of this booking that cannot be kept for the new dates.
            $availableIds = $search['available']->pluck('id')->all();

            $unavailableCurrent = $search['unavailable']->filter(function ($unit) use ($currentUnitIds) {
                return in_array((int) $unit->id, $currentUnitIds, true);
            });

            if ($mode === 'extend' && $unavailableCurrent->isEmpty()) {
                // Defensive: a current room that is simply missing from the available list.
                $missing = array_diff($currentUnitIds, array_map('intval', $availableIds));
                if (! empty($missing)) {
                    $unavailableCurrent = $reservation->items->pluck('unit')->filter(function ($unit) use ($missing) {
                        return $unit && in_array((int) $unit->id, $missing, true);
                    });
                }
            }
        }

        $guests = Guest::where('company_id', $reservation->company_id)
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->limit(500)
            ->get();

        if ($reservation->guest && ! $guests->contains('id', $reservation->guest_id)) {
            $guests->push($reservation->guest);
        }

        return view('company.reservations.edit', [
            'reservation' => $reservation,
            'property' => $property,
            'mode' => $mode,
            'ratePlans' => $ratePlans,
            'ratePlan' => $ratePlan,
            'search' => $search,
            'searchErrors' => $searchErrors,
            'quotes' => $quotes,
            'restricted' => $restricted,
            'currentUnitIds' => $currentUnitIds,
            'unavailableCurrent' => $unavailableCurrent,
            'guests' => $guests,
            'values' => compact('checkIn', 'checkOut', 'adults', 'children'),
            'paidCents' => $reservation->paidCents(),
        ]);
    }

    /**
     * Save the changes of a booking.
     *
     * The rooms are locked and checked again, the price is worked out again with the rate plan,
     * and the new total can never be less than the money already received.
     */
    public function update(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $mode = $reservation->editMode();

        if (! $mode) {
            return back()->withErrors(['status' => 'Only a confirmed or checked-in reservation can be edited.']);
        }

        $reservation->load(['property', 'items.unit']);

        $property = $reservation->property;
        $companyId = $reservation->company_id;
        $statusAtStart = $reservation->status;
        $first = $reservation->items->first();
        $today = now($property->timezone ?? config('app.timezone'))->toDateString();

        // A checked-in booking keeps its rooms, guest, check-in date and guests: the server sets them.
        if ($mode === 'extend') {
            $request->merge([
                'check_in' => $reservation->check_in->toDateString(),
                'adults' => $first->adults,
                'children' => $first->children,
                'unit_ids' => $reservation->items->pluck('unit_id')->all(),
                'guest_id' => $reservation->guest_id,
            ]);
        }

        $validated = $request->validate([
            'rate_plan_id' => [
                'required',
                Rule::exists('rate_plans', 'id')
                    ->where('company_id', $companyId)
                    ->where('property_id', $property->id)
                    ->where('status', 'active')
                    ->whereNull('deleted_at'),
            ],
            'guest_id' => [
                'required',
                Rule::exists('guests', 'id')
                    ->where('company_id', $companyId)
                    ->whereNull('deleted_at'),
            ],
            'check_in' => $mode === 'full' ? ['required', 'date', 'after_or_equal:' . $today] : ['required', 'date'],
            'check_out' => $mode === 'extend'
                ? ['required', 'date', 'after:check_in', 'after:' . $today]
                : ['required', 'date', 'after:check_in'],
            'adults' => ['required', 'integer', 'min:1', 'max:20'],
            'children' => ['nullable', 'integer', 'min:0', 'max:20'],
            'unit_ids' => ['required', 'array', 'min:1', 'max:10'],
            'unit_ids.*' => ['integer', 'distinct'],
            'source' => ['required', Rule::in(array_keys(Reservation::sources()))],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'unit_ids.required' => 'Please select at least one room or unit.',
            'unit_ids.min' => 'Please select at least one room or unit.',
            'rate_plan_id.required' => 'Please select a rate plan.',
            'rate_plan_id.exists' => 'The selected rate plan is not available for this property.',
        ]);

        $checkIn = $validated['check_in'];
        $checkOut = $validated['check_out'];
        $adults = (int) $validated['adults'];
        $children = (int) ($validated['children'] ?? 0);
        $unitIds = array_map('intval', $validated['unit_ids']);

        if (Carbon::parse($checkIn)->diffInDays(Carbon::parse($checkOut)) > self::MAX_NIGHTS) {
            throw ValidationException::withMessages([
                'check_out' => 'A reservation can be for up to ' . self::MAX_NIGHTS . ' nights.',
            ]);
        }

        $oldDates = $reservation->check_in->format('d M') . ' - ' . $reservation->check_out->format('d M Y');
        $oldRooms = $reservation->items->map(fn ($item) => $item->unit?->name)->filter()->sort()->values()->implode(', ');
        $oldTotalCents = $reservation->totalCents();

        $summary = DB::transaction(function () use (
            $request, $reservation, $property, $validated, $statusAtStart,
            $checkIn, $checkOut, $adults, $children, $unitIds, $oldDates, $oldRooms, $oldTotalCents
        ) {
            // 1. Lock the booking and check that nobody has changed its status meanwhile.
            $fresh = Reservation::lockForUpdate()->find($reservation->id);

            if (! $fresh || $fresh->status !== $statusAtStart) {
                throw ValidationException::withMessages([
                    'status' => 'The status of this reservation has just changed. Please open it again.',
                ]);
            }

            // 2. Lock the rooms, always in the same order, and check them again without this booking.
            $units = Unit::where('property_id', $property->id)
                ->whereIn('id', $unitIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($units->count() !== count($unitIds)) {
                throw ValidationException::withMessages([
                    'unit_ids' => 'Some of the selected rooms are not valid for this property.',
                ]);
            }

            foreach ($units as $unit) {
                $stillFree = $this->availability
                    ->availableQuery($property, $checkIn, $checkOut, $adults, $children, $fresh->id)
                    ->whereKey($unit->id)
                    ->exists();

                if (! $stillFree) {
                    throw ValidationException::withMessages([
                        'unit_ids' => 'Room ' . $unit->name . ' is not available for these dates. Please search again.',
                    ]);
                }
            }

            // 3. Work out the new price.
            $ratePlan = RatePlan::with('property')->find($validated['rate_plan_id']);

            $pricing = $this->pricing->quoteForUnits($ratePlan, $units, $checkIn, $checkOut, $adults, $children);

            if (! empty($pricing['missing'])) {
                $names = collect($pricing['missing'])->pluck('name')->implode(', ');

                throw ValidationException::withMessages([
                    'unit_ids' => 'No price is set in this rate plan for: ' . $names . '.',
                ]);
            }

            if (! empty($pricing['restricted'])) {
                $reasons = collect($pricing['restricted'])->map(function ($row) {
                    return $row['unit']->name . ' - ' . implode(' ', $row['reasons']);
                })->implode('; ');

                throw ValidationException::withMessages([
                    'unit_ids' => 'This rate plan does not allow this stay: ' . $reasons,
                ]);
            }

            // 4. The new total can never be less than the money already received.
            $paid = $fresh->paidCents();

            if ($pricing['cents'] < $paid) {
                throw ValidationException::withMessages([
                    'unit_ids' => 'The new total (' . $fresh->currency . ' ' . number_format($pricing['cents'] / 100, 2)
                        . ') is less than the money already received (' . $fresh->currency . ' ' . number_format($paid / 100, 2)
                        . '). Record a refund of at least ' . $fresh->currency . ' ' . number_format(($paid - $pricing['cents']) / 100, 2)
                        . ' on the reservation page first, then edit the booking.',
                ]);
            }

            // 5. Save the booking. The rooms and the night prices are written again.
            $fresh->update([
                'guest_id' => $validated['guest_id'],
                'rate_plan_id' => $ratePlan->id,
                'source' => $validated['source'],
                'check_in' => $checkIn,
                'check_out' => $checkOut,
                'adults' => $adults * $units->count(),
                'children' => $children * $units->count(),
                'subtotal_amount' => $pricing['subtotal'],
                'tax_amount' => $pricing['tax'],
                'total_amount' => $pricing['total'],
                'notes' => $validated['notes'] ?? null,
            ]);

            $fresh->items()->delete();

            foreach ($units as $unit) {
                $quote = $pricing['quotes'][$unit->id];

                $item = ReservationItem::create([
                    'company_id' => $fresh->company_id,
                    'reservation_id' => $fresh->id,
                    'unit_id' => $unit->id,
                    'check_in' => $checkIn,
                    'check_out' => $checkOut,
                    'adults' => $adults,
                    'children' => $children,
                    'total_amount' => $quote['total'],
                ]);

                $nightRows = [];

                foreach ($quote['nights'] as $night) {
                    $nightRows[] = [
                        'company_id' => $fresh->company_id,
                        'reservation_id' => $fresh->id,
                        'reservation_item_id' => $item->id,
                        'unit_id' => $unit->id,
                        'stay_date' => $night['date']->toDateString(),
                        'price' => $night['price'],
                        'price_type' => $night['type'],
                        'season_name' => $night['season'],
                        'extra_amount' => $night['extra'],
                        'tax_amount' => $night['tax'],
                        'tax_label' => $night['tax_label'],
                        'created_at' => now(),
                        'updated_at' => now(),
                    ];
                }

                ReservationNight::insert($nightRows);
            }

            // 6. Write what changed in the history.
            $newDates = Carbon::parse($checkIn)->format('d M') . ' - ' . Carbon::parse($checkOut)->format('d M Y');
            $newRooms = $units->pluck('name')->sort()->values()->implode(', ');
            $changes = [];

            if ($oldDates !== $newDates) {
                $changes[] = 'dates ' . $oldDates . ' to ' . $newDates;
            }

            if ($oldRooms !== $newRooms) {
                $changes[] = 'rooms ' . $oldRooms . ' to ' . $newRooms;
            }

            if ($oldTotalCents !== $pricing['cents']) {
                $changes[] = 'total ' . $fresh->currency . ' ' . number_format($oldTotalCents / 100, 2)
                    . ' to ' . number_format($pricing['cents'] / 100, 2);
            }

            $fresh->statusHistories()->create([
                'company_id' => $fresh->company_id,
                'old_status' => $fresh->status,
                'new_status' => $fresh->status,
                'note' => Str::limit('Booking edited: ' . ($changes ? implode('; ', $changes) : 'details updated'), 480),
                'changed_by' => $request->user()->id,
            ]);

            return $fresh->currency . ' ' . number_format($pricing['cents'] / 100, 2);
        });

        return redirect()
            ->route('company.reservations.show', $reservation)
            ->with('success', 'Reservation updated. The new total is ' . $summary . '.');
    }

    /**
     * Check the guest in. Allowed from the check-in date until before the check-out date.
     */
    public function checkIn(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $today = $this->today($reservation);

        if ($today < $reservation->check_in->toDateString()) {
            return back()->withErrors([
                'status' => 'Check-in is possible only from the check-in date (' . $reservation->check_in->format('d M Y') . ').',
            ]);
        }

        if ($today >= $reservation->check_out->toDateString()) {
            return back()->withErrors([
                'status' => 'The check-out date of this reservation has already passed.',
            ]);
        }

        $done = $this->changeStatus($request, $reservation, 'confirmed', 'checked_in', [
            'checked_in_at' => now(),
        ]);

        if (! $done) {
            return back()->withErrors(['status' => 'Only a confirmed reservation can be checked in.']);
        }

        return $this->finished($request, $reservation, 'Guest checked in successfully.');
    }

    /**
     * Check the guest out. The rooms become available again for the remaining dates.
     */
    public function checkOut(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        // A guest with an unpaid balance can be checked out only after the staff confirms it.
        $balance = $reservation->balanceCents();

        if ($balance > 0 && ! $request->boolean('allow_balance')) {
            return back()->withErrors([
                'status' => 'This guest still has a balance of ' . $reservation->currency . ' ' . number_format($balance / 100, 2)
                    . '. Collect the payment first, or confirm the check-out with the balance due.',
            ]);
        }

        $note = $balance > 0
            ? 'Checked out with an unpaid balance of ' . $reservation->currency . ' ' . number_format($balance / 100, 2)
            : null;

        $done = $this->changeStatus($request, $reservation, 'checked_in', 'checked_out', [
            'checked_out_at' => now(),
        ], $note);

        if (! $done) {
            return back()->withErrors(['status' => 'Only a checked-in reservation can be checked out.']);
        }

        return $this->finished($request, $reservation, 'Guest checked out successfully.');
    }

    /**
     * Mark a confirmed reservation as no-show. Allowed only from the check-in date.
     */
    public function noShow(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        if ($this->today($reservation) < $reservation->check_in->toDateString()) {
            return back()->withErrors([
                'status' => 'A reservation can be marked as no-show only from the check-in date (' . $reservation->check_in->format('d M Y') . ').',
            ]);
        }

        $done = $this->changeStatus($request, $reservation, 'confirmed', 'no_show', [
            'no_show_at' => now(),
        ]);

        if (! $done) {
            return back()->withErrors(['status' => 'Only a confirmed reservation can be marked as no-show.']);
        }

        return $this->finished($request, $reservation, 'Reservation marked as no-show. The rooms are available again.');
    }

    /**
     * Cancel a reservation. Its rooms become available again for those dates.
     */
    public function cancel(Request $request, Reservation $reservation): RedirectResponse
    {
        Gate::authorize('update', $reservation);

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        $done = $this->changeStatus($request, $reservation, 'confirmed', 'cancelled', [
            'cancelled_at' => now(),
            'cancellation_reason' => $validated['cancellation_reason'] ?? null,
        ], $validated['cancellation_reason'] ?? null);

        if (! $done) {
            return back()->withErrors(['cancellation_reason' => 'Only a confirmed reservation can be cancelled.']);
        }

        return redirect()
            ->route('company.reservations.show', $reservation)
            ->with('success', 'Reservation cancelled. The rooms are available again.');
    }

    /**
     * Move a reservation from one status to another.
     *
     * The row is locked first and the current status is checked again, so a double click
     * or two staff members can never apply the same change twice. Every change is written
     * to the status history.
     */
    private function changeStatus(
        Request $request,
        Reservation $reservation,
        string $from,
        string $to,
        array $extra = [],
        ?string $note = null
    ): bool {
        return DB::transaction(function () use ($request, $reservation, $from, $to, $extra, $note) {
            $fresh = Reservation::lockForUpdate()->find($reservation->id);

            if (! $fresh || $fresh->status !== $from) {
                return false;
            }

            $fresh->update(['status' => $to] + $extra);

            $fresh->statusHistories()->create([
                'company_id' => $fresh->company_id,
                'old_status' => $from,
                'new_status' => $to,
                'note' => $note,
                'changed_by' => $request->user()->id,
            ]);

            return true;
        });
    }

    /**
     * Today's date in the property's timezone.
     */
    private function today(Reservation $reservation): string
    {
        return now($reservation->property?->timezone ?? config('app.timezone'))->toDateString();
    }

    /**
     * The rate plan chosen on the page if it belongs to the property, otherwise the default one.
     */
    private function resolveRatePlan($ratePlans, int $propertyId, $requestedId): ?RatePlan
    {
        $forProperty = $ratePlans->where('property_id', $propertyId);

        return $forProperty->firstWhere('id', (int) $requestedId)
            ?? $forProperty->firstWhere('is_default', true)
            ?? $forProperty->first();
    }

    /**
     * After a front desk action, go back to the front desk page where it was started.
     * Otherwise open the reservation. Only the front desk address of this application is accepted.
     */
    private function finished(Request $request, Reservation $reservation, string $message): RedirectResponse
    {
        $returnTo = (string) $request->input('return_to');

        if ($returnTo !== '' && Str::startsWith($returnTo, route('company.front-desk.index'))) {
            return redirect()->to($returnTo)->with('success', $message);
        }

        return redirect()
            ->route('company.reservations.show', $reservation)
            ->with('success', $message);
    }

    /**
     * Unique booking reference, for example BK-261029-A7K2P.
     */
    private function makeReference(): string
    {
        do {
            $reference = 'BK-' . now()->format('ymd') . '-' . strtoupper(Str::random(5));
        } while (Reservation::withTrashed()->where('booking_reference', $reference)->exists());

        return $reference;
    }
}
