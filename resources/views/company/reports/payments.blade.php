@php
    $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-900/60';
    $money = fn ($amount) => number_format((float) $amount, 2);
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Payments Report</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            <a href="{{ route('company.reports.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; All reports</a>

            @include('company.reports._filters', ['route' => 'company.reports.payments'])

            @if ($data)
                @php $t = $data['totals']; @endphp

                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <div class="rounded-2xl bg-emerald-50/70 p-5 ring-1 ring-emerald-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-emerald-700/80">Payments received</p>
                        <p class="mt-2 text-xl font-bold text-emerald-600">{{ $currency }} {{ $money($t['received']) }}</p>
                    </div>
                    <div class="rounded-2xl bg-amber-50/70 p-5 ring-1 ring-amber-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-amber-700/80">Refunds</p>
                        <p class="mt-2 text-xl font-bold text-amber-600">{{ $currency }} {{ $money($t['refunded']) }}</p>
                    </div>
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Net received</p>
                        <p class="mt-2 text-xl font-bold text-indigo-600">{{ $currency }} {{ $money($t['received'] - $t['refunded']) }}</p>
                    </div>
                    <div class="rounded-2xl bg-rose-50/70 p-5 ring-1 ring-rose-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-rose-700/80">Voided entries</p>
                        <p class="mt-2 text-xl font-bold text-rose-600">{{ $data['voidedCount'] }}</p>
                        <p class="text-xs text-rose-700/60">{{ $currency }} {{ $money($data['voidedAmount']) }} (not counted above)</p>
                    </div>
                </div>

                <p class="text-xs text-slate-400">Money is counted on the date of the payment or the refund. Voided entries are left out.</p>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-3">
                    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100 xl:col-span-1">
                        <h4 class="px-5 pt-5 text-sm font-semibold text-indigo-700">By method</h4>
                        <div class="mt-3 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100">
                                <thead class="bg-indigo-50/60">
                                    <tr>
                                        <th class="{{ $th }}">Method</th>
                                        <th class="{{ $th }} text-right">Received</th>
                                        <th class="{{ $th }} text-right">Refunds</th>
                                        <th class="{{ $th }} text-right">Net</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($data['byMethod'] as $row)
                                        <tr>
                                            <td class="px-5 py-3 text-sm font-medium text-slate-800">{{ \App\Models\Payment::methods()[$row->label] ?? $row->label }}</td>
                                            <td class="px-5 py-3 text-right text-sm text-slate-800">{{ $money($row->received) }}</td>
                                            <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $money($row->refunded) }}</td>
                                            <td class="px-5 py-3 text-right text-sm font-semibold text-slate-800">{{ $money((float) $row->received - (float) $row->refunded) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="px-5 py-8 text-center text-sm text-slate-500">No payments in this period.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100 xl:col-span-2">
                        <h4 class="px-5 pt-5 text-sm font-semibold text-indigo-700">By day</h4>
                        <div class="mt-3 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100">
                                <thead class="bg-indigo-50/60">
                                    <tr>
                                        <th class="{{ $th }}">Date</th>
                                        <th class="{{ $th }} text-right">Payments received</th>
                                        <th class="{{ $th }} text-right">Refunds</th>
                                        <th class="{{ $th }} text-right">Net</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @forelse ($data['daily'] as $row)
                                        <tr>
                                            <td class="px-5 py-3 text-sm font-medium text-slate-800">{{ \Carbon\Carbon::parse($row->d)->format('D, d M Y') }}</td>
                                            <td class="px-5 py-3 text-right text-sm text-slate-800">{{ $money($row->received) }}</td>
                                            <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $money($row->refunded) }}</td>
                                            <td class="px-5 py-3 text-right text-sm font-semibold text-slate-800">{{ $money((float) $row->received - (float) $row->refunded) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="4" class="px-5 py-10 text-center text-sm text-slate-500">No payments in this period.</td></tr>
                                    @endforelse
                                </tbody>
                                @if ($data['daily']->isNotEmpty())
                                    <tfoot class="bg-slate-50">
                                        <tr>
                                            <td class="px-5 py-3 text-sm font-semibold text-slate-700">Total</td>
                                            <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $money($t['received']) }}</td>
                                            <td class="px-5 py-3 text-right text-sm font-semibold text-slate-700">{{ $money($t['refunded']) }}</td>
                                            <td class="px-5 py-3 text-right text-sm font-bold text-indigo-700">{{ $money($t['received'] - $t['refunded']) }}</td>
                                        </tr>
                                    </tfoot>
                                @endif
                            </table>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>
</x-app-layout>