@php
    $field = 'rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100';
    $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-900/60';
    $softBtn = 'rounded-lg px-3 py-1.5 text-sm font-medium transition';

    $appliesTo = function ($rule) {
        $min = $rule->min_amount !== null ? number_format((float) $rule->min_amount, 2) : null;
        $max = $rule->max_amount !== null ? number_format((float) $rule->max_amount, 2) : null;

        if ($min === null && $max === null) {
            return 'Every night';
        }

        if ($min === null) {
            return 'Nights up to ' . $max;
        }

        if ($max === null) {
            return 'Nights from ' . $min;
        }

        return 'Nights from ' . $min . ' to ' . $max;
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Taxes</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            {{-- Page heading --}}
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <div class="flex items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M9 14l6-6m-5.5.5h.01m4.99 5h.01M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16l3.5-2 3.5 2 3.5-2 3.5 2z" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Tax Rules</h3>
                        <p class="text-sm text-slate-500">Taxes are added on top of the night price in every new booking of {{ auth()->user()->company->name }}.</p>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('company.rate-plans.index') }}"
                        class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-200">Rates</a>
                    <a href="{{ route('company.taxes.create', request()->filled('property_id') ? ['property_id' => request('property_id')] : []) }}"
                        class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
                        + Add Tax Rule
                    </a>
                </div>
            </div>

            @if (session('success'))
                <div class="flex items-center gap-2 rounded-xl bg-emerald-50 px-4 py-3 text-sm text-emerald-800 ring-1 ring-emerald-100">
                    <span class="h-2 w-2 rounded-full bg-emerald-500"></span>
                    {{ session('success') }}
                </div>
            @endif

            @if ($errors->any())
                <div class="rounded-xl bg-rose-50 px-4 py-3 text-sm text-rose-800 ring-1 ring-rose-100">
                    {{ $errors->first() }}
                </div>
            @endif

            {{-- Filter --}}
            <form method="GET" action="{{ route('company.taxes.index') }}"
                class="flex flex-wrap items-end gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
                <div class="w-full sm:w-72">
                    <label for="property_id" class="mb-1.5 block text-xs font-medium text-slate-500">Property</label>
                    <select id="property_id" name="property_id" onchange="this.form.submit()" class="{{ $field }} w-full">
                        <option value="">All properties</option>
                        @foreach ($properties as $property)
                            <option value="{{ $property->id }}" @selected((int) request('property_id') === $property->id)>{{ $property->name }}</option>
                        @endforeach
                    </select>
                </div>

                @if (request()->filled('property_id'))
                    <a href="{{ route('company.taxes.index') }}"
                        class="rounded-xl bg-slate-100 px-4 py-2.5 text-sm font-medium text-slate-600 transition hover:bg-slate-200">Clear</a>
                @endif
            </form>

            {{-- Tax rules --}}
            <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-indigo-50/60">
                            <tr>
                                <th class="{{ $th }}">Tax</th>
                                <th class="{{ $th }}">Property</th>
                                <th class="{{ $th }}">Rate</th>
                                <th class="{{ $th }}">Applies To</th>
                                <th class="{{ $th }}">Status</th>
                                <th class="{{ $th }}">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse ($taxRules as $rule)
                                <tr class="transition hover:bg-indigo-50/40 {{ $rule->isActive() ? '' : 'opacity-70' }}">
                                    <td class="px-5 py-4 font-semibold text-slate-900">{{ $rule->name }}</td>
                                    <td class="px-5 py-4 text-sm text-slate-700">
                                        {{ $rule->property?->name }}
                                        <div class="text-xs text-slate-400">{{ $rule->property?->currency }}</div>
                                    </td>
                                    <td class="px-5 py-4 text-sm font-semibold text-slate-800">{{ rtrim(rtrim(number_format((float) $rule->rate, 2, '.', ''), '0'), '.') }}%</td>
                                    <td class="px-5 py-4 text-sm text-slate-600">{{ $appliesTo($rule) }}</td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1
                                            {{ $rule->isActive() ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                            {{ ucfirst($rule->status) }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('company.taxes.edit', $rule) }}"
                                                class="{{ $softBtn }} bg-indigo-50 text-indigo-700 hover:bg-indigo-100">Edit</a>

                                            <form method="POST" action="{{ route('company.taxes.status', $rule) }}"
                                                onsubmit="return confirm('{{ $rule->isActive() ? 'Deactivate' : 'Activate' }} this tax rule?')">
                                                @csrf
                                                @method('PATCH')
                                                <button type="submit"
                                                    class="{{ $softBtn }} {{ $rule->isActive() ? 'bg-rose-50 text-rose-600 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                                    {{ $rule->isActive() ? 'Deactivate' : 'Activate' }}
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-16 text-center">
                                        <p class="text-sm font-medium text-slate-700">No tax rules yet. Bookings have no tax.</p>
                                        <a href="{{ route('company.taxes.create') }}"
                                            class="text-sm font-semibold text-indigo-600 hover:text-indigo-800">+ Add your first tax rule</a>
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>
</x-app-layout>
