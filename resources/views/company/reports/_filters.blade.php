{{-- Filters of every report. Needs $route, $properties, $selected, $from, $to, $today, $problems --}}
@php
    $field = 'rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100';
    $quickBtn = 'rounded-lg bg-slate-100 px-3 py-1.5 text-xs font-medium text-slate-600 transition hover:bg-indigo-50 hover:text-indigo-700';

    $base = array_filter(['property_id' => $selected?->id]);

    $quick = [
        'This month' => [$today->copy()->startOfMonth(), $today->copy()->endOfMonth()->startOfDay()],
        'Last month' => [$today->copy()->subMonthNoOverflow()->startOfMonth(), $today->copy()->subMonthNoOverflow()->endOfMonth()->startOfDay()],
        'Last 30 days' => [$today->copy()->subDays(29), $today->copy()],
        'Next 30 days' => [$today->copy(), $today->copy()->addDays(29)],
    ];
@endphp

<div class="space-y-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
    <form method="GET" action="{{ route($route) }}" class="flex flex-wrap items-end gap-4">
        <div class="w-full sm:w-64">
            <label for="property_id" class="mb-1.5 block text-xs font-medium text-slate-500">Property</label>
            <select id="property_id" name="property_id" onchange="this.form.submit()" class="{{ $field }} w-full">
                <option value="">All properties</option>
                @foreach ($properties as $property)
                    <option value="{{ $property->id }}" @selected($selected && $selected->id === $property->id)>{{ $property->name }}</option>
                @endforeach
            </select>
        </div>

        <div>
            <label for="from" class="mb-1.5 block text-xs font-medium text-slate-500">From</label>
            <input id="from" name="from" type="date" value="{{ $from->toDateString() }}" class="{{ $field }}">
        </div>

        <div>
            <label for="to" class="mb-1.5 block text-xs font-medium text-slate-500">To</label>
            <input id="to" name="to" type="date" value="{{ $to->toDateString() }}" class="{{ $field }}">
        </div>

        <button type="submit"
            class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
            Show Report
        </button>

        @if (empty($problems))
            <a href="{{ route($route, array_merge($base, ['from' => $from->toDateString(), 'to' => $to->toDateString(), 'export' => 'csv'])) }}"
                class="rounded-xl bg-emerald-50 px-5 py-2.5 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-200 transition hover:bg-emerald-100">
                Export CSV
            </a>
        @endif
    </form>

    <div class="flex flex-wrap items-center gap-2">
        <span class="text-xs text-slate-400">Quick periods:</span>
        @foreach ($quick as $label => [$qFrom, $qTo])
            <a href="{{ route($route, array_merge($base, ['from' => $qFrom->toDateString(), 'to' => $qTo->toDateString()])) }}"
                class="{{ $quickBtn }}">{{ $label }}</a>
        @endforeach
    </div>
</div>

@if (! empty($problems))
    <div class="rounded-2xl bg-amber-50 px-5 py-4 text-sm text-amber-800 ring-1 ring-amber-100">
        <ul class="list-disc pl-5">
            @foreach ($problems as $problem)
                <li>{{ $problem }}</li>
            @endforeach
        </ul>
    </div>
@endif