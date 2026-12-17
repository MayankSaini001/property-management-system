@php
    $company = $reservation->company;
    $property = $reservation->property;
    $guest = $reservation->guest;
    $timezone = $property?->timezone ?? config('app.timezone');
    $invoiceNumber = 'INV-' . $reservation->booking_reference;

    $totalCents = $reservation->totalCents();
    $receivedCents = $reservation->receivedCents();
    $refundedCents = $reservation->refundedCents();
    $paidCents = $reservation->paidCents();
    $balanceCents = $reservation->balanceCents();
    $isClosedBooking = in_array($reservation->status, ['cancelled', 'no_show'], true);

    $entries = $reservation->payments->filter(function ($entry) {
        return ! $entry->isVoided();
    })->sortBy(['paid_on', 'id'])->values();

    $hasNights = $reservation->items->contains(function ($item) {
        return $item->nights->isNotEmpty();
    });

    // Tax added to the nights, added up by name (for example GST 12%).
    $taxGroups = $reservation->items->flatMap(function ($item) {
        return $item->nights;
    })->filter(function ($night) {
        return (float) $night->tax_amount > 0;
    })->groupBy(function ($night) {
        return $night->tax_label ?: 'Tax';
    })->map(function ($group) {
        return (int) round($group->sum(fn ($night) => (float) $night->tax_amount) * 100);
    });

    $subtotalCents = (int) round(((float) $reservation->subtotal_amount) * 100);

    $money = function (int $cents) use ($reservation) {
        return $reservation->currency . ' ' . number_format($cents / 100, 2);
    };
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Invoice {{ $invoiceNumber }}</h2>
    </x-slot>

    <style>
        @media print {
            nav, header, .no-print { display: none !important; }
            body, .print-bg { background: #fff !important; }
            .print-card { box-shadow: none !important; border: 0 !important; }
        }
    </style>

    <div class="print-bg min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="mx-auto max-w-4xl px-6">

            <div class="no-print mb-4 flex items-center justify-between">
                <a href="{{ route('company.reservations.show', $reservation) }}"
                    class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; Back to reservation</a>

                <button type="button" onclick="window.print()"
                    class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
                    Print / Save as PDF
                </button>
            </div>

            <div class="print-card rounded-2xl bg-white p-10 shadow-sm ring-1 ring-slate-100">

                @if ($isClosedBooking)
                    <div class="mb-6 rounded-xl bg-amber-50 px-4 py-3 text-center text-sm font-semibold text-amber-700 ring-1 ring-amber-200">
                        This reservation is {{ $reservation->status === 'cancelled' ? 'cancelled' : 'marked as no-show' }}.
                    </div>
                @endif

                {{-- Company and invoice details --}}
                <div class="flex flex-wrap items-start justify-between gap-6 border-b border-slate-200 pb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900">{{ $company?->name }}</h1>
                        <p class="mt-1 text-sm font-medium text-slate-600">{{ $property?->name }}</p>
                        @if ($property)
                            <p class="text-sm text-slate-500">
                                {{ collect([$property->address, $property->city, $property->state, $property->countryName(), $property->postal_code])->filter()->implode(', ') }}
                            </p>
                            <p class="text-sm text-slate-500">
                                {{ collect([$property->phone, $property->email])->filter()->implode(' | ') }}
                            </p>
                        @endif
                    </div>

                    <div class="text-right">
                        <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Invoice</p>
                        <p class="mt-1 text-xl font-bold text-indigo-700">{{ $invoiceNumber }}</p>
                        <p class="text-sm text-slate-500">Date: {{ now($timezone)->format('d M Y') }}</p>
                        <p class="text-sm text-slate-500">Booking: {{ $reservation->booking_reference }}</p>
                    </div>
                </div>

                {{-- Guest and stay --}}
                <div class="mt-6 grid grid-cols-1 gap-8 md:grid-cols-2">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Bill to</p>
                        <p class="mt-1 font-semibold text-slate-900">{{ $guest?->fullName() ?? 'Guest' }}</p>
                        @if ($guest)
                            <p class="text-sm text-slate-600">{{ collect([$guest->email, $guest->phone])->filter()->implode(' | ') }}</p>
                            <p class="text-sm text-slate-600">
                                {{ collect([$guest->address, $guest->city, $guest->state, $guest->countryName(), $guest->postal_code])->filter()->implode(', ') }}
                            </p>
                        @endif
                    </div>

                    <div>
                        <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Stay</p>
                        <p class="mt-1 text-sm text-slate-800">
                            {{ $reservation->check_in->format('D, d M Y') }} to {{ $reservation->check_out->format('D, d M Y') }}
                        </p>
                        <p class="text-sm text-slate-600">
                            {{ $reservation->nights() }} night{{ $reservation->nights() > 1 ? 's' : '' }},
                            {{ $reservation->adults }} adult{{ $reservation->adults > 1 ? 's' : '' }}@if ($reservation->children > 0), {{ $reservation->children }} child{{ $reservation->children > 1 ? 'ren' : '' }}@endif
                        </p>
                        @if ($reservation->ratePlan)
                            <p class="text-sm text-slate-600">Rate plan: {{ $reservation->ratePlan->name }}</p>
                        @endif
                    </div>
                </div>

                {{-- Charges --}}
                <div class="mt-8 overflow-hidden rounded-xl ring-1 ring-slate-200">
                    <table class="min-w-full text-sm">
                        <thead class="bg-slate-50">
                            <tr>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Description</th>
                                <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-slate-500">Details</th>
                                <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-slate-500">Amount</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @foreach ($reservation->items as $item)
                                <tr class="bg-indigo-50/50">
                                    <td colspan="2" class="px-4 py-2.5 font-semibold text-slate-900">
                                        {{ $item->unit?->name }}
                                        <span class="font-normal text-slate-500">- {{ $item->unit?->roomType?->name ?? 'Villa unit' }}</span>
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-bold text-slate-900">
                                        {{ $money((int) round(((float) $item->total_amount) * 100)) }}
                                    </td>
                                </tr>

                                @foreach ($item->nights as $night)
                                    <tr>
                                        <td class="px-4 py-2 pl-8 text-slate-600">{{ $night->stay_date->format('D, d M Y') }}</td>
                                        <td class="px-4 py-2 text-slate-500">
                                            {{ ucfirst($night->price_type) }} night{{ $night->season_name ? ' - ' . $night->season_name : '' }}
                                        </td>
                                        <td class="px-4 py-2 text-right text-slate-700">
                                            {{ number_format((float) $night->price, 2) }}
                                            @if ((float) $night->extra_amount > 0)
                                                <div class="text-xs text-slate-500">+ {{ number_format((float) $night->extra_amount, 2) }} extra guests</div>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            @endforeach

                            @unless ($hasNights)
                                <tr>
                                    <td colspan="3" class="px-4 py-4 text-center text-sm text-slate-500">
                                        Night-wise charges are not available for this booking.
                                    </td>
                                </tr>
                            @endunless
                        </tbody>
                    </table>
                </div>

                {{-- Totals --}}
                <div class="mt-6 flex justify-end">
                    <dl class="w-full max-w-sm space-y-2 text-sm">
                        @if ($taxGroups->isNotEmpty())
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Subtotal</dt>
                                <dd class="font-semibold text-slate-900">{{ $money($subtotalCents) }}</dd>
                            </div>
                            @foreach ($taxGroups as $taxName => $taxCents)
                                <div class="flex justify-between">
                                    <dt class="text-slate-500">{{ $taxName }}</dt>
                                    <dd class="font-semibold text-slate-900">{{ $money($taxCents) }}</dd>
                                </div>
                            @endforeach
                        @endif
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Total charges</dt>
                            <dd class="font-semibold text-slate-900">{{ $money($totalCents) }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-slate-500">Payments received</dt>
                            <dd class="font-semibold text-emerald-700">{{ $money($receivedCents) }}</dd>
                        </div>
                        @if ($refundedCents > 0)
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Refunds given</dt>
                                <dd class="font-semibold text-rose-600">- {{ $money($refundedCents) }}</dd>
                            </div>
                            <div class="flex justify-between">
                                <dt class="text-slate-500">Net paid</dt>
                                <dd class="font-semibold text-slate-900">{{ $money($paidCents) }}</dd>
                            </div>
                        @endif
                        <div class="flex justify-between border-t border-slate-200 pt-3 text-base">
                            @if ($isClosedBooking)
                                <dt class="font-bold text-slate-900">Refund due</dt>
                                <dd class="font-extrabold text-amber-700">{{ $money($paidCents) }}</dd>
                            @else
                                <dt class="font-bold text-slate-900">Balance due</dt>
                                <dd class="font-extrabold {{ $balanceCents > 0 ? 'text-rose-700' : 'text-emerald-700' }}">{{ $money($balanceCents) }}</dd>
                            @endif
                        </div>
                    </dl>
                </div>

                {{-- Payments --}}
                @if ($entries->isNotEmpty())
                    <div class="mt-8">
                        <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">Payments and refunds</p>

                        <div class="mt-2 overflow-hidden rounded-xl ring-1 ring-slate-200">
                            <table class="min-w-full text-sm">
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($entries as $entry)
                                        <tr>
                                            <td class="px-4 py-2 text-slate-600">{{ $entry->paid_on->format('d M Y') }}</td>
                                            <td class="px-4 py-2 font-medium text-slate-800">{{ $entry->receipt_number }}</td>
                                            <td class="px-4 py-2 text-slate-500">
                                                {{ $entry->isRefund() ? 'Refund' : 'Payment' }} - {{ \App\Models\Payment::methods()[$entry->method] ?? $entry->method }}
                                            </td>
                                            <td class="px-4 py-2 text-right font-semibold {{ $entry->isRefund() ? 'text-rose-600' : 'text-slate-800' }}">
                                                {{ $entry->isRefund() ? '-' : '' }}{{ $entry->currency }} {{ number_format((float) $entry->amount, 2) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                <p class="mt-10 text-center text-xs text-slate-400">
                    All amounts are in {{ $reservation->currency }}. This is a computer generated invoice. Thank you for staying with us.
                </p>
            </div>

        </div>
    </div>
</x-app-layout>
