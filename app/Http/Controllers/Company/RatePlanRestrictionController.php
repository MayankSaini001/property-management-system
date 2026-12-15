<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\RatePlan;
use App\Models\RatePlanRestriction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class RatePlanRestrictionController extends Controller
{
    /**
     * Show the Add Restriction form.
     */
    public function create(RatePlan $ratePlan): View
    {
        Gate::authorize('update', $ratePlan);

        $restriction = new RatePlanRestriction();

        return view('company.rate-plans.restrictions.create', array_merge(
            $this->formData($ratePlan),
            compact('ratePlan', 'restriction')
        ));
    }

    /**
     * Save a new restriction.
     */
    public function store(Request $request, RatePlan $ratePlan): RedirectResponse
    {
        Gate::authorize('update', $ratePlan);

        $data = $this->validated($request, $ratePlan);

        // company_id and rate_plan_id come from the server, never from the form.
        RatePlanRestriction::create($data + [
            'company_id' => $ratePlan->company_id,
            'rate_plan_id' => $ratePlan->id,
        ]);

        return redirect()
            ->route('company.rate-plans.edit', $ratePlan)
            ->with('success', 'Restriction added successfully.');
    }

    /**
     * Show the Edit Restriction form.
     */
    public function edit(RatePlanRestriction $restriction): View
    {
        $ratePlan = $restriction->ratePlan;

        Gate::authorize('update', $ratePlan);

        return view('company.rate-plans.restrictions.edit', array_merge(
            $this->formData($ratePlan),
            compact('ratePlan', 'restriction')
        ));
    }

    /**
     * Update a restriction.
     */
    public function update(Request $request, RatePlanRestriction $restriction): RedirectResponse
    {
        $ratePlan = $restriction->ratePlan;

        Gate::authorize('update', $ratePlan);

        $restriction->update($this->validated($request, $ratePlan));

        return redirect()
            ->route('company.rate-plans.edit', $ratePlan)
            ->with('success', 'Restriction updated successfully.');
    }

    /**
     * Remove a restriction. Bookings that are already saved are not changed.
     */
    public function destroy(RatePlanRestriction $restriction): RedirectResponse
    {
        $ratePlan = $restriction->ratePlan;

        Gate::authorize('update', $ratePlan);

        $restriction->delete();

        return redirect()
            ->route('company.rate-plans.edit', $ratePlan)
            ->with('success', 'Restriction removed successfully.');
    }

    /**
     * Data needed by the form: the property and the room types or units a restriction can be limited to.
     */
    private function formData(RatePlan $ratePlan): array
    {
        $property = $ratePlan->property;
        $isHotel = $property->type === 'hotel';

        $targets = $isHotel
            ? $property->roomTypes()->orderBy('name')->get()
            : $property->units()->orderBy('name')->get();

        return compact('property', 'isHotel', 'targets');
    }

    /**
     * Validate the form and return the values to save.
     */
    private function validated(Request $request, RatePlan $ratePlan): array
    {
        $property = $ratePlan->property;
        $isHotel = $property->type === 'hotel';

        $targetIds = ($isHotel ? $property->roomTypes() : $property->units())->pluck('id')->all();

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:120'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'target_id' => ['nullable', Rule::in($targetIds)],
            'min_stay' => ['nullable', 'integer', 'min:1', 'max:365'],
            'max_stay' => ['nullable', 'integer', 'min:1', 'max:365'],
            'closed_to_arrival' => ['nullable', 'boolean'],
            'closed_to_departure' => ['nullable', 'boolean'],
            'stop_sell' => ['nullable', 'boolean'],
        ]);

        $min = $validated['min_stay'] ?? null;
        $max = $validated['max_stay'] ?? null;

        if ($min !== null && $max !== null && (int) $max < (int) $min) {
            throw ValidationException::withMessages([
                'max_stay' => 'The maximum stay cannot be less than the minimum stay.',
            ]);
        }

        $cta = (bool) ($validated['closed_to_arrival'] ?? false);
        $ctd = (bool) ($validated['closed_to_departure'] ?? false);
        $stop = (bool) ($validated['stop_sell'] ?? false);

        if ($min === null && $max === null && ! $cta && ! $ctd && ! $stop) {
            throw ValidationException::withMessages([
                'stop_sell' => 'Choose at least one rule: a minimum or maximum stay, closed to arrival or departure, or stop sell.',
            ]);
        }

        $targetId = isset($validated['target_id']) ? (int) $validated['target_id'] : null;

        return [
            'name' => $validated['name'] ?? null,
            'start_date' => $validated['start_date'],
            'end_date' => $validated['end_date'],
            'room_type_id' => $isHotel ? $targetId : null,
            'unit_id' => $isHotel ? null : $targetId,
            'min_stay' => $min !== null ? (int) $min : null,
            'max_stay' => $max !== null ? (int) $max : null,
            'closed_to_arrival' => $cta,
            'closed_to_departure' => $ctd,
            'stop_sell' => $stop,
        ];
    }
}
