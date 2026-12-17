{{-- Shared fields for Add / Edit Tax Rule. Needs $taxRule. $properties is used only when adding. --}}
@php
    $input = 'w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100';
    $label = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
    $error = 'mt-1 text-sm text-rose-600';
    $creating = isset($properties);
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

    <div class="sm:col-span-2">
        @if ($creating)
            <label for="property_id" class="{{ $label }}">Property *</label>
            <select id="property_id" name="property_id" required class="{{ $input }}">
                <option value="">Select property</option>
                @foreach ($properties as $property)
                    <option value="{{ $property->id }}" @selected((string) old('property_id', $taxRule->property_id) === (string) $property->id)>
                        {{ $property->name }} ({{ $property->currency }})
                    </option>
                @endforeach
            </select>
            @error('property_id') <p class="{{ $error }}">{{ $message }}</p> @enderror
        @else
            <p class="{{ $label }}">Property</p>
            <p class="rounded-xl bg-slate-50 px-4 py-2.5 text-sm font-medium text-slate-700">
                {{ $taxRule->property?->name }} ({{ $taxRule->property?->currency }})
            </p>
        @endif
    </div>

    <div>
        <label for="name" class="{{ $label }}">Tax Name *</label>
        <input id="name" name="name" type="text" required maxlength="60" value="{{ old('name', $taxRule->name) }}"
            class="{{ $input }}" placeholder="e.g. GST, CGST, SGST, Service charge">
        @error('name') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="rate" class="{{ $label }}">Rate (%) *</label>
        <input id="rate" name="rate" type="number" step="0.01" min="0.01" max="100" required
            value="{{ old('rate', $taxRule->rate) }}" class="{{ $input }}" placeholder="e.g. 12">
        @error('rate') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="min_amount" class="{{ $label }}">Applies from (price per night)</label>
        <input id="min_amount" name="min_amount" type="number" step="0.01" min="0" max="9999999.99"
            value="{{ old('min_amount', $taxRule->min_amount) }}" class="{{ $input }}" placeholder="Empty = no lower limit">
        @error('min_amount') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="max_amount" class="{{ $label }}">Applies up to (price per night)</label>
        <input id="max_amount" name="max_amount" type="number" step="0.01" min="0" max="9999999.99"
            value="{{ old('max_amount', $taxRule->max_amount) }}" class="{{ $input }}" placeholder="Empty = no upper limit">
        @error('max_amount') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="status" class="{{ $label }}">Status *</label>
        <select id="status" name="status" required class="{{ $input }}">
            <option value="active" @selected(old('status', $taxRule->status) === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $taxRule->status) === 'inactive')>Inactive</option>
        </select>
        @error('status') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div class="sm:col-span-2 rounded-xl bg-indigo-50 px-5 py-4 text-sm text-indigo-900 ring-1 ring-indigo-100">
        <p class="font-semibold">How the tax is worked out</p>
        <ul class="mt-1 list-disc pl-5 text-indigo-800">
            <li>The tax is added <strong>on top</strong> of the night price (room price plus extra guest charges).</li>
            <li>The limits look at the price of <strong>one night</strong>, and both limits are included.</li>
            <li>Every active rule that fits the night is added. For two taxes together (for example CGST and SGST) add two rules.</li>
            <li>Example for a hotel with 12% GST up to 7,500 and 18% above: one rule "GST" 12% with up to <strong>7500</strong>, and one rule "GST" 18% from <strong>7500.01</strong>.</li>
        </ul>
    </div>

</div>
