@php
    $reports = [
        ['route' => 'company.reports.occupancy', 'title' => 'Occupancy', 'text' => 'Rooms sold every day, occupancy %, ADR and RevPAR, with arrivals and departures.', 'color' => 'bg-sky-50 text-sky-600'],
        ['route' => 'company.reports.revenue', 'title' => 'Revenue', 'text' => 'Room revenue, extra guest charges and tax by day, property, booking source and tax name.', 'color' => 'bg-emerald-50 text-emerald-600'],
        ['route' => 'company.reports.payments', 'title' => 'Payments', 'text' => 'Money received and refunded by day and by method, and the voided entries.', 'color' => 'bg-amber-50 text-amber-600'],
        ['route' => 'company.reports.bookings', 'title' => 'Bookings', 'text' => 'All bookings of a period with status, source, value, paid and balance, cancellations and no-shows.', 'color' => 'bg-violet-50 text-violet-600'],
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Reports</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h3 class="text-lg font-semibold text-slate-900">Reports</h3>
                <p class="text-sm text-slate-500">Choose a report. Every report can be filtered by property and period, and downloaded as a CSV file for Excel.</p>
            </div>

            <div class="grid grid-cols-1 gap-5 md:grid-cols-2">
                @foreach ($reports as $report)
                    <a href="{{ route($report['route']) }}"
                        class="group rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100 transition hover:shadow-md hover:ring-indigo-200">
                        <span class="inline-flex rounded-xl px-3 py-1 text-xs font-semibold {{ $report['color'] }}">Report</span>
                        <h4 class="mt-3 text-lg font-semibold text-slate-900 group-hover:text-indigo-700">{{ $report['title'] }}</h4>
                        <p class="mt-1 text-sm text-slate-500">{{ $report['text'] }}</p>
                    </a>
                @endforeach
            </div>

        </div>
    </div>
</x-app-layout>