@php
    $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-900/60';
    $money = fn ($amount) => number_format((float) $amount, 2);
    $statusStyles = [
        'confirmed' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'checked_in' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'checked_out' => 'bg-slate-100 text-slate-600 ring-slate-200',
        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'no_show' => 'bg-amber-50 text-amber-700 ring-amber-200',
    ];
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Bookings Report</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            <a href="{{ route('company.reports.index') }}" class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; All reports</a>

            @include('company.reports._filters', ['route' => 'company.reports.bookings'])

            @if ($data)
                @php $s = $data['stats']; @endphp

                <p class="text-xs text-slate-400">Bookings that arrive in this period. Cancelled and no-show bookings are listed but not counted in the value, paid and balance.</p>

                <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                    <div class="rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-slate-500">Bookings</p>
                        <p class="mt-2 text-3xl font-bold text-indigo-600">{{ $s['bookings'] }}</p>
                        <p class="text-xs text-slate-400">{{ $s['counted'] }} sold, {{ $s['room_nights'] }} room nights</p>
                    </div>
                    <div class="rounded-2xl bg-emerald-50/70 p-5 ring-1 ring-emerald-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-emerald-700/80">Booking value</p>
                        <p class="mt-2 text-xl font-bold text-emerald-600">{{ $currency }} {{ $money($s['value']) }}</p>
                        <p class="text-xs text-emerald-700/60">Paid {{ $money($s['paid']) }} / Balance {{ $money($s['balance']) }}</p>
                    </div>
                    <div class="rounded-2xl bg-rose-50/70 p-5 ring-1 ring-rose-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-rose-700/80">Cancellations</p>
                        <p class="mt-2 text-3xl font-bold text-rose-600">{{ $s['cancelled'] }}</p>
                        <p class="text-xs text-rose-700/60">{{ number_format($s['cancel_rate'], 1) }}% of bookings, {{ $s['no_shows'] }} no-show</p>
                    </div>
                    <div class="rounded-2xl bg-violet-50/70 p-5 ring-1 ring-violet-100">
                        <p class="text-xs font-medium uppercase tracking-wide text-violet-700/80">Average stay</p>
                        <p class="mt-2 text-3xl font-bold text-violet-600">{{ number_format($s['avg_stay'], 1) }}</p>
                        <p class="text-xs text-violet-700/60">nights, booked {{ number_format($s['avg_lead'], 0) }} days ahead</p>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                    <h4 class="px-5 pt-5 text-sm font-semibold text-indigo-700">By booking source</h4>
                    <div class="mt-3 overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-indigo-50/60">
                                <tr>
                                    <th class="{{ $th }}">Source</th>
                                    <th class="{{ $th }} text-right">Bookings</th>
                                    <th class="{{ $th }} text-right">Value (sold)</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data['bySource'] as $row)
                                    <tr>
                                        <td class="px-5 py-3 text-sm font-medium text-slate-800">{{ $row['label'] }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $row['count'] }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-800">{{ $money($row['value']) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="3" class="px-5 py-8 text-center text-sm text-slate-500">No bookings in this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100">
                            <thead class="bg-indigo-50/60">
                                <tr>
                                    <th class="{{ $th }}">Reference</th>
                                    <th class="{{ $th }}">Guest</th>
                                    <th class="{{ $th }}">Property</th>
                                    <th class="{{ $th }}">Rooms</th>
                                    <th class="{{ $th }}">Stay</th>
                                    <th class="{{ $th }}">Source</th>
                                    <th class="{{ $th }}">Status</th>
                                    <th class="{{ $th }} text-right">Total</th>
                                    <th class="{{ $th }} text-right">Paid</th>
                                    <th class="{{ $th }} text-right">Balance</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse ($data['reservations'] as $r)
                                    <tr class="transition hover:bg-indigo-50/40">
                                        <td class="px-5 py-3 text-sm">
                                            <a href="{{ route('company.reservations.show', $r) }}" class="font-semibold text-indigo-600 hover:text-indigo-800">{{ $r->booking_reference }}</a>
                                        </td>
                                        <td class="px-5 py-3 text-sm text-slate-800">{{ $r->guest?->fullName() }}</td>
                                        <td class="px-5 py-3 text-sm text-slate-600">{{ $r->property?->name }}</td>
                                        <td class="px-5 py-3 text-sm text-slate-600">{{ $r->items->map(fn ($item) => $item->unit?->name)->filter()->implode(', ') }}</td>
                                        <td class="px-5 py-3 text-sm text-slate-700">
                                            {{ $r->check_in->format('d M') }} - {{ $r->check_out->format('d M Y') }}
                                            <div class="text-xs text-slate-400">{{ $r->nights() }} night{{ $r->nights() > 1 ? 's' : '' }}</div>
                                        </td>
                                        <td class="px-5 py-3 text-sm text-slate-600">{{ \App\Models\Reservation::sources()[$r->source] ?? $r->source }}</td>
                                        <td class="px-5 py-3">
                                            <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1 {{ $statusStyles[$r->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                                {{ \App\Models\Reservation::statuses()[$r->status] ?? $r->status }}
                                            </span>
                                        </td>
                                        <td class="px-5 py-3 text-right text-sm font-semibold text-slate-800">{{ $money($r->totalCents() / 100) }}</td>
                                        <td class="px-5 py-3 text-right text-sm text-slate-600">{{ $money($r->paidCents() / 100) }}</td>
                                        <td class="px-5 py-3 text-right text-sm {{ $r->balanceCents() > 0 ? 'font-semibold text-rose-600' : 'text-slate-600' }}">{{ $money($r->balanceCents() / 100) }}</td>
                                    </tr>
                                @empty
                                    <tr><td colspan="10" class="px-5 py-12 text-center text-sm text-slate-500">No bookings arrive in this period.</td></tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($data['limited'])
                    <p class="text-xs text-amber-600">Only the first {{ $data['limit'] }} bookings are shown. Choose a shorter period or a property to see the rest.</p>
                @endif
            @endif

        </div>
    </div>
</x-app-layout>