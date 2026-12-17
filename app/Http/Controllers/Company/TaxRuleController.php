<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\TaxRule;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class TaxRuleController extends Controller
{
    /**
     * List the tax rules of the logged-in Company Admin's company.
     */
    public function index(Request $request): View
    {
        Gate::authorize('viewAny', TaxRule::class);

        $companyId = $request->user()->company_id;

        $properties = Property::where('company_id', $companyId)->orderBy('name')->get();

        $taxRules = TaxRule::where('company_id', $companyId)
            ->with('property')
            ->when($request->filled('property_id'), function ($query) use ($request) {
                $query->where('property_id', (int) $request->input('property_id'));
            })
            ->orderBy('property_id')
            ->orderBy('name')
            ->orderBy('min_amount')
            ->get();

        return view('company.taxes.index', compact('taxRules', 'properties'));
    }

    /**
     * Show the Add Tax Rule form.
     */
    public function create(Request $request): View
    {
        Gate::authorize('create', TaxRule::class);

        $properties = Property::where('company_id', $request->user()->company_id)
            ->orderBy('name')
            ->get();

        $taxRule = new TaxRule([
            'property_id' => $request->input('property_id'),
            'status' => 'active',
        ]);

        return view('company.taxes.create', compact('taxRule', 'properties'));
    }

    /**
     * Save a new tax rule.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', TaxRule::class);

        $companyId = $request->user()->company_id;

        $propertyIds = Property::where('company_id', $companyId)->pluck('id')->all();

        $validated = $request->validate(array_merge(
            ['property_id' => ['required', Rule::in($propertyIds)]],
            $this->rules()
        ));

        $this->checkLimits($validated);

        // company_id comes from the server, never from the form.
        TaxRule::create([
            'company_id' => $companyId,
            'property_id' => $validated['property_id'],
        ] + $this->values($validated));

        return redirect()
            ->route('company.taxes.index')
            ->with('success', 'Tax rule added successfully.');
    }

    /**
     * Show the Edit Tax Rule form.
     */
    public function edit(TaxRule $taxRule): View
    {
        Gate::authorize('update', $taxRule);

        $taxRule->load('property');

        return view('company.taxes.edit', compact('taxRule'));
    }

    /**
     * Update a tax rule. Bookings that are already saved keep the tax they were booked with.
     */
    public function update(Request $request, TaxRule $taxRule): RedirectResponse
    {
        Gate::authorize('update', $taxRule);

        $validated = $request->validate($this->rules());

        $this->checkLimits($validated);

        $taxRule->update($this->values($validated));

        return redirect()
            ->route('company.taxes.index')
            ->with('success', 'Tax rule updated successfully.');
    }

    /**
     * Activate or deactivate a tax rule.
     */
    public function toggleStatus(TaxRule $taxRule): RedirectResponse
    {
        Gate::authorize('update', $taxRule);

        $taxRule->update(['status' => $taxRule->isActive() ? 'inactive' : 'active']);

        return back()->with(
            'success',
            $taxRule->isActive() ? 'Tax rule activated successfully.' : 'Tax rule deactivated successfully.'
        );
    }

    private function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:60'],
            'rate' => ['required', 'numeric', 'min:0.01', 'max:100'],
            'min_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'max_amount' => ['nullable', 'numeric', 'min:0', 'max:9999999.99'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ];
    }

    private function checkLimits(array $validated): void
    {
        $min = $validated['min_amount'] ?? null;
        $max = $validated['max_amount'] ?? null;

        if ($min !== null && $max !== null && (float) $max < (float) $min) {
            throw ValidationException::withMessages([
                'max_amount' => 'The upper limit cannot be less than the lower limit.',
            ]);
        }
    }

    private function values(array $validated): array
    {
        return [
            'name' => $validated['name'],
            'rate' => round((float) $validated['rate'], 2),
            'min_amount' => isset($validated['min_amount']) ? round((float) $validated['min_amount'], 2) : null,
            'max_amount' => isset($validated['max_amount']) ? round((float) $validated['max_amount'], 2) : null,
            'status' => $validated['status'],
        ];
    }
}
