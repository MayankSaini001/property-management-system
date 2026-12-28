@php
    $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-900/60';
    $money = fn ($amount) => number_format((float) $amount, 2);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Occupancy Report</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            <a href="{{ route('company.reports.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; All reports</a>

            @include('company.reports._filters', ['route' => 'company.reports.occupancy'])

            @if ($data)
                @php $t = $data['totals']; @endphp

                <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                    <div class="rounded-2xl bg-sky-50/70 p-5 ring-1 ring-sky-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-sky-700/80">Occupancy</p>
                        <p class="mt-2 text-3xl font-bold text-sky-600">{{ number_format($t['occupancy'], 1) }}%</p>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Room nights sold</p>
                        <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $t['sold'] }}</p>
                        <p class="text-xs text-slate-400">of {{ $t['available'] }} available</p>
                    </div>
                    <div class="rounded-2xl bg-emerald-50/70 p-5 ring-1 ring-emerald-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-emerald-700/80">Room revenue</p>
                        <p class="mt-2 text-2xl font-bold text-emerald-600">{{ $currency }} {{ $money($t['revenue']) }}</p>
                    </div>
                    <div class="rounded-2xl bg-amber-50/70 p-5 ring-1 ring-amber-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-amber-700/80">ADR</p>
                        <p class="mt-2 text-2xl font-bold text-amber-600">{{ $money($t['adr']) }}</p>
                        <p class="text-xs text-amber-700/60">Revenue per room sold</p>
                    </div>
                    <div class="rounded-2xl bg-violet-50/70 p-5 ring-1 ring-violet-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-violet-700/80">RevPAR</p>
                        <p class="mt-2 text-2xl font-bold text-violet-600">{{ $money($t['revpar']) }}</p>
                        <p class="text-xs text-violet-700/60">Revenue per available room</p>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-indigo-50/60">
                                <tr>
                                    <th class="{{ $th }}">Date</th>
                                    <th class="{{ $th }} text-right">Available</th>
                                    <th class="{{ $th }} text-right">Occupied</th>
                                    <th class="{{ $th }}">Occupancy</th>
                                    <th class="{{ $th }} text-right">Arrivals</th>
                                    <th class="{{ $th }} text-right">Departures</th>
                                    <th class="{{ $th }} text-right">Revenue</th>
                                    <th class="{{ $th }} text-right">ADR</th>
                                    <th class="{{ $th }} text-right">RevPAR</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($data['rows'] as $row)
                                    <tr class="{{ $row['date']->isWeekend() ? 'bg-slate-50/70' : '' }}">
                                        <td class="px-5 py-3 text-sm font-medium text-slate-800">{{ $row['date']->format('D, d M Y') }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $row['capacity'] }}</td>
                                        <td class="px-5 py-3 text-right text-sm font-semibold text-slate-800">{{ $row['occupied'] }}</td>
                                        <td class="px-5 py-3">
                                            <div class="flex items-center gap-3">
                                                <div class="h-2 w-28 overflow-hidden rounded-full bg-slate-100">
                                                    <div class="h-2 rounded-full bg-indigo-500" style="width: {{ min(100, round($row['occupancy'])) }}%"></div>
                                                </div>
                                                <span class="w-12 text-sm text-slate-600">{{ number_format($row['occupancy'], 0) }}%</span>
                                            </div>
                                        </td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $row['arrivals'] }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $row['departures'] }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-800">{{ $money($row['revenue']) }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $money($row['adr']) }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $money($row['revpar']) }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-slate-50">
                                <tr>
                                    <td class="px-5 py-3 text-sm font-semibold text-slate-700">Total</td>
                                    <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $t['available'] }}</td>
                                    <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $t['sold'] }}</td>
                                    <td class="px-5 py-3 text-sm font-semibold text-slate-700">{{ number_format($t['occupancy'], 1) }}%</td>
                                    <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $t['arrivals'] }}</td>
                                    <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $t['departures'] }}</td>
                                    <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $money($t['revenue']) }}</td>
                                    <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $money($t['adr']) }}</td>
                                    <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $money($t['revpar']) }}</td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </div>

                <p class="text-xs text-slate-400">
                    Cancelled and no-show bookings are not counted. A room under maintenance or an owner-use block is not counted as available for those dates.
                    Bookings made before pricing was added have no saved night prices, so they count as rooms sold with no revenue.
                </p>
            @endif

        </div>
    </div>
</x-app-layout>