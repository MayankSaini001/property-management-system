@php
    $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-900/60';
    $money = fn ($amount) => number_format((float) $amount, 2);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Revenue Report</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            <a href="{{ route('company.reports.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; All reports</a>

            @include('company.reports._filters', ['route' => 'company.reports.revenue'])

            @if ($data)
                @php
                    $t = $data['totals'];
                    $gross = $t['room'] + $t['extra'] + $t['tax'];
                    $groups = [
                        'By property' => $data['byProperty'],
                        'By booking source' => $data['bySource'],
                    ];
                @endphp

                <div class="grid grid-cols-2 gap-4 lg:grid-cols-5">
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Room nights</p>
                        <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $t['nights'] }}</p>
                    </div>
                    <div class="rounded-2xl bg-emerald-50/70 p-5 ring-1 ring-emerald-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-emerald-700/80">Room revenue</p>
                        <p class="mt-2 text-xl font-bold text-emerald-600">{{ $currency }} {{ $money($t['room']) }}</p>
                    </div>
                    <div class="rounded-2xl bg-sky-50/70 p-5 ring-1 ring-sky-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-sky-700/80">Extra guests</p>
                        <p class="mt-2 text-xl font-bold text-sky-600">{{ $currency }} {{ $money($t['extra']) }}</p>
                    </div>
                    <div class="rounded-2xl bg-amber-50/70 p-5 ring-1 ring-amber-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-amber-700/80">Tax</p>
                        <p class="mt-2 text-xl font-bold text-amber-600">{{ $currency }} {{ $money($t['tax']) }}</p>
                    </div>
                    <div class="rounded-2xl bg-violet-50/70 p-5 ring-1 ring-violet-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-violet-700/80">Total billed</p>
                        <p class="mt-2 text-xl font-bold text-violet-600">{{ $currency }} {{ $money($gross) }}</p>
                    </div>
                </div>

                <p class="text-xs text-slate-400">
                    Revenue is counted on the night that the guest stays (not on the day of booking or payment). Cancelled and no-show bookings are not counted.
                </p>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    @foreach ($groups as $title => $rows)
                        <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                            <h4 class="px-5 pt-5 text-sm font-semibold text-indigo-700">{{ $title }}</h4>
                            <div class="mt-3 overflow-x-auto">
                                <table class="min-w-full divide-y divide-slate-100">
                                    <thead class="bg-indigo-50/60">
                                        <tr>
                                            <th class="{{ $th }}">{{ $title === 'By property' ? 'Property' : 'Source' }}</th>
                                            <th class="{{ $th }} text-right">Nights</th>
                                            <th class="{{ $th }} text-right">Room</th>
                                            <th class="{{ $th }} text-right">Extra</th>
                                            <th class="{{ $th }} text-right">Tax</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @forelse ($rows as $row)
                                            <tr>
                                                <td class="px-5 py-3 text-sm font-medium text-slate-800">
                                                    {{ $title === 'By booking source' ? (\App\Models\Reservation::sources()[$row->label] ?? $row->label) : $row->label }}
                                                </td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $row->nights }}</td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-800">{{ $money($row->room) }}</td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $money($row->extra) }}</td>
                                                <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $money($row->tax) }}</td>
                                            </tr>
                                        @empty
                                            <tr><td colspan="5" class="px-5 py-8 text-center text-sm text-slate-500">No data for this period.</td></tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endforeach
                </div>

                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                    <h4 class="px-5 pt-5 text-sm font-semibold text-indigo-700">Tax summary</h4>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-indigo-50/60">
                                <tr>
                                    <th class="{{ $th }}">Tax</th>
                                    <th class="{{ $th }} text-right">Nights</th>
                                    <th class="{{ $th }} text-right">Tax collected</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data['byTax'] as $row)
                                    <tr>
                                        <td class="px-5 py-3 text-sm font-medium text-slate-800">{{ $row->label }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $row->nights }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-800">{{ $money($row->tax) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">No tax in this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                    <h4 class="px-5 pt-5 text-sm font-semibold text-indigo-700">By day</h4>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-indigo-50/60">
                                <tr>
                                    <th class="{{ $th }}">Stay date</th>
                                    <th class="{{ $th }} text-right">Room nights</th>
                                    <th class="{{ $th }} text-right">Room revenue</th>
                                    <th class="{{ $th }} text-right">Extra guests</th>
                                    <th class="{{ $th }} text-right">Tax</th>
                                    <th class="{{ $th }} text-right">Total</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data['daily'] as $row)
                                    <tr>
                                        <td class="px-5 py-3 text-sm font-medium text-slate-800">{{ \Carbon\Carbon::parse($row->d)->format('D, d M Y') }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $row->nights }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-800">{{ $money($row->room) }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $money($row->extra) }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $money($row->tax) }}</td>
                                        <td class="px-5 py-3 text-right text-sm font-semibold text-slate-800">{{ $money((float) $row->room + (float) $row->extra + (float) $row->tax) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">No sold nights in this period.</td></tr>
                                @endforelse
                            </tbody>
                            @if ($data['daily']->isNotEmpty())
                                <tfoot class="bg-slate-50">
                                    <tr>
                                        <td class="px-5 py-3 text-sm font-semibold text-slate-700">Total</td>
                                        <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $t['nights'] }}</td>
                                        <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $money($t['room']) }}</td>
                                        <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $money($t['extra']) }}</td>
                                        <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $money($t['tax']) }}</td>
                                        <td class="px-5 py-3 text-right text-sm font-bold text-indigo-700">{{ $money($gross) }}</td>
                                    </tr>
                                </tfoot>
                            @endif
                        </table>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>