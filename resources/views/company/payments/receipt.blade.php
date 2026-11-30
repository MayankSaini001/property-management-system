@php
    $reservation = $payment->reservation;
    $company = $reservation?->company;
    $property = $payment->property;
    $guest = $reservation?->guest;
    $refund = $payment->isRefund();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">{{ $refund ? 'Refund Voucher' : 'Payment Receipt' }} - {{ $payment->receipt_number }}</h2>
    </x-slot>

    <style>
        @media print {
            nav, header, .no-print { display: none !important; }
            body, .print-bg { background: #fff !important; }
            .print-card { box-shadow: none !important; border: 0 !important; }
        }
    </style>

    <div class="print-bg min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="mx-auto max-w-2xl px-6">

            <div class="no-print mb-4 flex items-center justify-between">
                <a href="{{ $reservation ? route('company.reservations.show', $reservation) : route('company.payments.index') }}"
                    class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; Back</a>

                <button type="button" onclick="window.print()"
                    class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
                    Print / Save as PDF
                </button>
            </div>

            <div class="print-card relative overflow-hidden rounded-2xl bg-white p-10 shadow-sm ring-1 ring-slate-100">

                @if ($payment->isVoided())
                    <div class="mb-6 rounded-xl bg-rose-50 px-4 py-3 text-center ring-1 ring-rose-200">
                        <p class="text-lg font-extrabold tracking-widest text-rose-600">VOID</p>
                        <p class="text-sm text-rose-700">{{ $payment->void_reason }} ({{ $payment->voided_at->format('d M Y, H:i') }})</p>
                    </div>
                @endif

                {{-- Company --}}
                <div class="flex items-start justify-between gap-6 border-b border-slate-200 pb-6">
                    <div>
                        <h1 class="text-2xl font-bold text-slate-900">{{ $company?->name }}</h1>
                        <p class="mt-1 text-sm text-slate-500">{{ $property?->name }}</p>
                        @if ($property)
                            <p class="text-sm text-slate-500">
                                {{ collect([$property->address, $property->city, $property->state, $property->countryName()])->filter()->implode(', ') }}
                            </p>
                            <p class="text-sm text-slate-500">
                                {{ collect([$property->phone, $property->email])->filter()->implode(' | ') }}
                            </p>
                        @endif
                    </div>

                    <div class="text-right">
                        <p class="text-xs font-semibold uppercase tracking-widest text-slate-400">{{ $refund ? 'Refund voucher' : 'Payment receipt' }}</p>
                        <p class="mt-1 text-lg font-bold text-indigo-700">{{ $payment->receipt_number }}</p>
                        <p class="text-sm text-slate-500">{{ $payment->paid_on->format('d M Y') }}</p>
                    </div>
                </div>

                {{-- Amount --}}
                <div class="mt-8 rounded-xl {{ $refund ? 'bg-amber-50' : 'bg-emerald-50' }} px-6 py-5 text-center">
                    <p class="text-sm {{ $refund ? 'text-amber-700' : 'text-emerald-700' }}">
                        {{ $refund ? 'Amount refunded' : 'Amount received' }}
                    </p>
                    <p class="mt-1 text-3xl font-extrabold {{ $refund ? 'text-amber-700' : 'text-emerald-700' }}">
                        {{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}
                    </p>
                </div>

                {{-- Details --}}
                <dl class="mt-8 grid grid-cols-2 gap-x-8 gap-y-5 text-sm">
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-400">{{ $refund ? 'Refunded to' : 'Received from' }}</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">{{ $guest?->fullName() ?? 'Guest' }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-400">Booking reference</dt>
                        <dd class="mt-0.5 font-semibold text-slate-800">{{ $reservation?->booking_reference }}</dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-400">Stay</dt>
                        <dd class="mt-0.5 text-slate-800">
                            @if ($reservation)
                                {{ $reservation->check_in->format('d M Y') }} - {{ $reservation->check_out->format('d M Y') }}
                                ({{ $reservation->nights() }} night{{ $reservation->nights() > 1 ? 's' : '' }})
                            @endif
                        </dd>
                    </div>
                    <div>
                        <dt class="text-xs uppercase tracking-wide text-slate-400">Method</dt>
                        <dd class="mt-0.5 text-slate-800">{{ \App\Models\Payment::methods()[$payment->method] ?? $payment->method }}</dd>
                    </div>
                    @if ($payment->reference)
                        <div>
                            <dt class="text-xs uppercase tracking-wide text-slate-400">Reference</dt>
                            <dd class="mt-0.5 text-slate-800">{{ $payment->reference }}</dd>
                        </div>
                    @endif
                    @if ($payment->notes)
                        <div class="col-span-2">
                            <dt class="text-xs uppercase tracking-wide text-slate-400">{{ $refund ? 'Reason' : 'Note' }}</dt>
                            <dd class="mt-0.5 text-slate-800">{{ $payment->notes }}</dd>
                        </div>
                    @endif
                </dl>

                {{-- Booking position --}}
                @if ($reservation)
                    <div class="mt-8 grid grid-cols-3 gap-3 rounded-xl border border-slate-100 bg-slate-50 px-5 py-4 text-center text-sm">
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Booking total</p>
                            <p class="mt-0.5 font-bold text-slate-800">{{ $reservation->currency }} {{ number_format($reservation->totalCents() / 100, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Paid (net)</p>
                            <p class="mt-0.5 font-bold text-slate-800">{{ $reservation->currency }} {{ number_format($reservation->paidCents() / 100, 2) }}</p>
                        </div>
                        <div>
                            <p class="text-xs uppercase tracking-wide text-slate-400">Balance</p>
                            <p class="mt-0.5 font-bold text-slate-800">{{ $reservation->currency }} {{ number_format($reservation->balanceCents() / 100, 2) }}</p>
                        </div>
                    </div>
                @endif

                <div class="mt-12 flex items-end justify-between text-sm text-slate-500">
                    <p>Received by: {{ $payment->creator?->name ?? '-' }}</p>
                    <p class="border-t border-slate-300 pt-1 px-6">Authorised signature</p>
                </div>

                <p class="mt-8 text-center text-xs text-slate-400">This is a computer generated document. Thank you.</p>
            </div>

        </div>
    </div>
</x-app-layout>
