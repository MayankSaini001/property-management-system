{{-- Shared fields for Add / Edit Restriction. Needs $ratePlan, $restriction, $property, $isHotel, $targets --}}
@php
    $input = 'w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100';
    $label = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
    $error = 'mt-1 text-sm text-rose-600';
    $section = 'mb-4 text-sm font-semibold text-indigo-700';
    $currentTarget = $isHotel ? $restriction->room_type_id : $restriction->unit_id;
@endphp

<div class="space-y-8">

    {{-- Dates and scope --}}
    <div>
        <h4 class="{{ $section }}">Dates and scope</h4>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div class="sm:col-span-3">
                <label for="name" class="{{ $label }}">Name (optional)</label>
                <input id="name" name="name" type="text" value="{{ old('name', $restriction->name) }}"
                    class="{{ $input }}" placeholder="e.g. Christmas week, Long weekend">
                @error('name') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="start_date" class="{{ $label }}">From Date *</label>
                <input id="start_date" name="start_date" type="date" required
                    value="{{ old('start_date', optional($restriction->start_date)->format('Y-m-d')) }}" class="{{ $input }}">
                @error('start_date') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="end_date" class="{{ $label }}">To Date (included) *</label>
                <input id="end_date" name="end_date" type="date" required
                    value="{{ old('end_date', optional($restriction->end_date)->format('Y-m-d')) }}" class="{{ $input }}">
                @error('end_date') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="target_id" class="{{ $label }}">Applies to</label>
                <select id="target_id" name="target_id" class="{{ $input }}">
                    <option value="">{{ $isHotel ? 'All room types' : 'All villa units' }}</option>
                    @foreach ($targets as $target)
                        <option value="{{ $target->id }}" @selected((int) old('target_id', $currentTarget) === $target->id)>{{ $target->name }}</option>
                    @endforeach
                </select>
                @error('target_id') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    {{-- Stay length --}}
    <div>
        <h4 class="{{ $section }}">Stay length</h4>
        <p class="-mt-2 mb-4 text-sm text-slate-500">
            Looks at the check-in date: the rule applies when the guest arrives inside the dates above. Leave empty for no limit.
        </p>

        <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
            <div>
                <label for="min_stay" class="{{ $label }}">Minimum stay (nights)</label>
                <input id="min_stay" name="min_stay" type="number" min="1" max="365"
                    value="{{ old('min_stay', $restriction->min_stay) }}" class="{{ $input }}" placeholder="e.g. 3">
                @error('min_stay') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </div>

            <div>
                <label for="max_stay" class="{{ $label }}">Maximum stay (nights)</label>
                <input id="max_stay" name="max_stay" type="number" min="1" max="365"
                    value="{{ old('max_stay', $restriction->max_stay) }}" class="{{ $input }}" placeholder="e.g. 14">
                @error('max_stay') <p class="{{ $error }}">{{ $message }}</p> @enderror
            </div>
        </div>
    </div>

    {{-- Closing rules --}}
    <div>
        <h4 class="{{ $section }}">Closing rules</h4>

        <div class="space-y-3">
            <label class="flex items-start gap-3">
                <input type="hidden" name="closed_to_arrival" value="0">
                <input type="checkbox" name="closed_to_arrival" value="1" @checked(old('closed_to_arrival', $restriction->closed_to_arrival))
                    class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>
                    <span class="text-sm font-medium text-slate-800">Closed to arrival</span>
                    <span class="block text-xs text-slate-500">No guest can check in on these dates.</span>
                </span>
            </label>

            <label class="flex items-start gap-3">
                <input type="hidden" name="closed_to_departure" value="0">
                <input type="checkbox" name="closed_to_departure" value="1" @checked(old('closed_to_departure', $restriction->closed_to_departure))
                    class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>
                    <span class="text-sm font-medium text-slate-800">Closed to departure</span>
                    <span class="block text-xs text-slate-500">No guest can check out on these dates.</span>
                </span>
            </label>

            <label class="flex items-start gap-3">
                <input type="hidden" name="stop_sell" value="0">
                <input type="checkbox" name="stop_sell" value="1" @checked(old('stop_sell', $restriction->stop_sell))
                    class="mt-0.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>
                    <span class="text-sm font-medium text-slate-800">Stop sell</span>
                    <span class="block text-xs text-slate-500">This rate plan is not sold for any night inside these dates.</span>
                </span>
            </label>

            @error('stop_sell') <p class="{{ $error }}">{{ $message }}</p> @enderror
        </div>
    </div>

</div>
