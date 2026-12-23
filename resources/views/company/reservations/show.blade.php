@php
    $statusStyles = [
        'confirmed' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'checked_in' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'checked_out' => 'bg-slate-100 text-slate-600 ring-slate-200',
        'cancelled' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'no_show' => 'bg-amber-50 text-amber-700 ring-amber-200',
    ];
    $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-900/60';
    $dt = 'text-xs uppercase tracking-wide text-slate-400';
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Reservation {{ $reservation->booking_reference }}</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            <a href="{{ route('company.reservations.index') }}"
                class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; Back to Reservations</a>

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

            {{-- Header --}}
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <div>
                    <p class="text-xs font-medium uppercase tracking-wide text-slate-400">Booking reference</p>
                    <h3 class="text-2xl font-bold text-slate-900">{{ $reservation->booking_reference }}</h3>
                    <p class="mt-1 text-sm text-slate-500">
                        Created {{ $reservation->created_at->format('d M Y, H:i') }}
                        @if ($reservation->creator)
                            by {{ $reservation->creator->name }}
                        @endif
                    </p>
                </div>

                <div class="flex flex-wrap items-center gap-3">
                    @if ($reservation->editMode() && auth()->user()->can('reservations.manage'))
                        <a href="{{ route('company.reservations.edit', $reservation) }}"
                            class="rounded-xl bg-white px-4 py-2 text-sm font-semibold text-indigo-700 shadow-sm ring-1 ring-indigo-200 transition hover:bg-indigo-50">
                            Edit booking
                        </a>
                    @endif

                    <span class="rounded-full px-4 py-1.5 text-sm font-semibold ring-1 {{ $statusStyles[$reservation->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                    {{ \App\Models\Reservation::statuses()[$reservation->status] ?? ucfirst($reservation->status) }}
                </span>
                </div>
            </div>

            <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">

                {{-- Left: stay, guest, property --}}
                <div class="space-y-6 lg:col-span-1">
                    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                        <h4 class="text-sm font-semibold text-indigo-700">Stay</h4>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div>
                                <dt class="{{ $dt }}">Check-in</dt>
                                <dd class="text-slate-800">{{ $reservation->check_in->format('l, d M Y') }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $dt }}">Check-out</dt>
                                <dd class="text-slate-800">{{ $reservation->check_out->format('l, d M Y') }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $dt }}">Nights</dt>
                                <dd class="text-slate-800">{{ $reservation->nights() }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $dt }}">Guests</dt>
                                <dd class="text-slate-800">
                                    {{ $reservation->adults }} adult{{ $reservation->adults > 1 ? 's' : '' }}
                                    @if ($reservation->children > 0)
                                        + {{ $reservation->children }} child{{ $reservation->children > 1 ? 'ren' : '' }}
                                    @endif
                                </dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                        <h4 class="text-sm font-semibold text-indigo-700">Guest</h4>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div>
                                <dt class="{{ $dt }}">Name</dt>
                                <dd class="text-slate-800">
                                    @if ($reservation->guest && ! $reservation->guest->trashed())
                                        <a href="{{ route('company.guests.show', $reservation->guest) }}"
                                            class="font-semibold text-indigo-600 hover:text-indigo-800">{{ $reservation->guest->fullName() }}</a>
                                    @else
                                        {{ $reservation->guest?->fullName() ?? 'Deleted guest' }}
                                    @endif
                                </dd>
                            </div>
                            <div>
                                <dt class="{{ $dt }}">Email</dt>
                                <dd class="text-slate-800">{{ $reservation->guest?->email ?: '-' }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $dt }}">Phone</dt>
                                <dd class="text-slate-800">{{ $reservation->guest?->phone ?: '-' }}</dd>
                            </div>
                        </dl>
                    </div>

                    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                        <h4 class="text-sm font-semibold text-indigo-700">Booking</h4>
                        <dl class="mt-4 space-y-3 text-sm">
                            <div>
                                <dt class="{{ $dt }}">Property</dt>
                                <dd class="text-slate-800">{{ $reservation->property?->name }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $dt }}">Source</dt>
                                <dd class="text-slate-800">{{ \App\Models\Reservation::sources()[$reservation->source] ?? ucfirst($reservation->source) }}</dd>
                            </div>
                            <div>
                                <dt class="{{ $dt }}">Rate plan</dt>
                                <dd class="text-slate-800">
                                    {{ $reservation->ratePlan?->name ?? 'No rate plan (booked before pricing was added)' }}
                                </dd>
                            </div>
                            <div>
                                <dt class="{{ $dt }}">Total amount</dt>
                                <dd class="text-lg font-bold text-indigo-700">
                                    {{ $reservation->currency }} {{ number_format((float) $reservation->total_amount, 2) }}
                                </dd>
                            </div>
                        </dl>
                    </div>
                </div>

                {{-- Right: rooms, notes, cancel --}}
                <div class="space-y-6 lg:col-span-2">
                    <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                        <div class="px-6 pt-6">
                            <h4 class="text-sm font-semibold text-indigo-700">Rooms</h4>
                        </div>
                        <div class="mt-4 overflow-x-auto">
                            <table class="min-w-full divide-y divide-slate-100">
                                <thead class="bg-indigo-50/60">
                                    <tr>
                                        <th class="{{ $th }}">Room / Unit</th>
                                        <th class="{{ $th }}">Room Type</th>
                                        <th class="{{ $th }}">Dates</th>
                                        <th class="{{ $th }}">Guests</th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($reservation->items as $item)
                                        <tr>
                                            <td class="px-5 py-4 font-semibold text-slate-900">{{ $item->unit?->name }}</td>
                                            <td class="px-5 py-4 text-sm text-slate-600">{{ $item->unit?->roomType?->name ?? '-' }}</td>
                                            <td class="px-5 py-4 text-sm text-slate-600">
                                                {{ $item->check_in->format('d M') }} - {{ $item->check_out->format('d M Y') }}
                                            </td>
                                            <td class="px-5 py-4 text-sm text-slate-600">
                                                {{ $item->adults }}A + {{ $item->children }}C
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>

                    {{-- Price breakdown --}}
                    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-sm font-semibold text-indigo-700">Price breakdown</h4>
                            <div class="text-right text-sm">
                                @if ((float) $reservation->tax_amount > 0)
                                    <p class="text-slate-500">
                                        Subtotal {{ $reservation->currency }} {{ number_format((float) $reservation->subtotal_amount, 2) }}
                                        + Tax {{ number_format((float) $reservation->tax_amount, 2) }}
                                    </p>
                                @endif
                                <p class="font-bold text-slate-800">
                                    Total {{ $reservation->currency }} {{ number_format((float) $reservation->total_amount, 2) }}
                                </p>
                            </div>
                        </div>

                        @if ($reservation->items->every(fn ($item) => $item->nights->isEmpty()))
                            <p class="mt-4 rounded-xl border border-dashed border-slate-200 px-4 py-6 text-center text-sm text-slate-500">
                                No night-wise prices are saved for this booking. It was made before pricing was added.
                            </p>
                        @else
                            <div class="mt-4 space-y-5">
                                @foreach ($reservation->items as $item)
                                    <div class="overflow-hidden rounded-xl ring-1 ring-slate-100">
                                        <div class="flex items-center justify-between bg-indigo-50/60 px-4 py-2.5">
                                            <p class="text-sm font-semibold text-slate-800">
                                                {{ $item->unit?->name }}
                                                <span class="font-normal text-slate-500">- {{ $item->unit?->roomType?->name ?? 'Villa unit' }}</span>
                                            </p>
                                            <p class="text-sm font-bold text-indigo-700">
                                                {{ $reservation->currency }} {{ number_format((float) $item->total_amount, 2) }}
                                            </p>
                                        </div>

                                        <table class="min-w-full divide-y divide-slate-100 text-sm">
                                            <tbody class="divide-y divide-slate-100">
                                                @foreach ($item->nights as $night)
                                                    <tr>
                                                        <td class="px-4 py-2 text-slate-700">{{ $night->stay_date->format('D, d M Y') }}</td>
                                                        <td class="px-4 py-2 text-slate-500">{{ ucfirst($night->price_type) }}</td>
                                                        <td class="px-4 py-2 text-slate-500">
                                                            @if ($night->season_name)
                                                                <span class="rounded-full bg-violet-50 px-2 py-0.5 text-xs font-medium text-violet-700 ring-1 ring-violet-200">{{ $night->season_name }}</span>
                                                            @else
                                                                Base price
                                                            @endif
                                                        </td>
                                                        <td class="px-4 py-2 text-right font-medium text-slate-800">
                                                            {{ number_format((float) $night->price, 2) }}
                                                            @if ((float) $night->extra_amount > 0)
                                                                <div class="text-xs font-normal text-slate-500">+ {{ number_format((float) $night->extra_amount, 2) }} extra guests</div>
                                                            @endif
                                                            @if ((float) $night->tax_amount > 0)
                                                                <div class="text-xs font-normal text-slate-500">+ {{ number_format((float) $night->tax_amount, 2) }} {{ $night->tax_label }}</div>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>

                    {{-- Payments --}}
                    @php
                        $payStatus = $reservation->paymentStatus();
                        $payStyles = [
                            'not_priced' => 'bg-slate-100 text-slate-600 ring-slate-200',
                            'unpaid' => 'bg-rose-50 text-rose-700 ring-rose-200',
                            'partial' => 'bg-amber-50 text-amber-700 ring-amber-200',
                            'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
                            'refund_due' => 'bg-amber-50 text-amber-700 ring-amber-200',
                            'closed' => 'bg-slate-100 text-slate-600 ring-slate-200',
                        ];
                        $totalCents = $reservation->totalCents();
                        $paidCents = $reservation->paidCents();
                        $refundedCents = $reservation->refundedCents();
                        $balanceCents = $reservation->balanceCents();
                        $isClosedBooking = in_array($reservation->status, ['cancelled', 'no_show'], true);
                        $payable = in_array($reservation->status, ['confirmed', 'checked_in', 'checked_out'], true);
                        $todayDate = now($reservation->property?->timezone ?? config('app.timezone'))->toDateString();
                        $payInput = 'w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100';
                        $payTh = 'px-4 py-2.5 text-left text-xs font-semibold uppercase tracking-wide text-indigo-900/60';
                    @endphp

                    <div id="payments-card" class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h4 class="text-sm font-semibold text-indigo-700">Payments</h4>

                            <div class="flex items-center gap-2">
                                <span class="rounded-full px-3 py-1 text-xs font-semibold ring-1 {{ $payStyles[$payStatus] }}">
                                    {{ \App\Models\Reservation::paymentStatuses()[$payStatus] }}
                                </span>

                                @if ($totalCents > 0)
                                    <a href="{{ route('company.reservations.invoice', $reservation) }}"
                                        class="rounded-lg bg-indigo-50 px-3 py-1 text-xs font-semibold text-indigo-700 ring-1 ring-indigo-100 transition hover:bg-indigo-100">
                                        Invoice
                                    </a>
                                @endif
                            </div>
                        </div>

                        <div class="mt-4 grid grid-cols-3 gap-3">
                            <div class="rounded-xl bg-slate-50 px-4 py-3">
                                <p class="text-xs uppercase tracking-wide text-slate-400">Total</p>
                                <p class="mt-1 text-base font-bold text-slate-800">{{ $reservation->currency }} {{ number_format($totalCents / 100, 2) }}</p>
                            </div>
                            <div class="rounded-xl bg-emerald-50/70 px-4 py-3">
                                <p class="text-xs uppercase tracking-wide text-emerald-700/70">Paid (net)</p>
                                <p class="mt-1 text-base font-bold text-emerald-700">{{ $reservation->currency }} {{ number_format($paidCents / 100, 2) }}</p>
                                @if ($refundedCents > 0)
                                    <p class="text-xs text-emerald-700/70">after refunds of {{ number_format($refundedCents / 100, 2) }}</p>
                                @endif
                            </div>

                            @if ($isClosedBooking)
                                <div class="rounded-xl {{ $paidCents > 0 ? 'bg-amber-50/70' : 'bg-slate-50' }} px-4 py-3">
                                    <p class="text-xs uppercase tracking-wide {{ $paidCents > 0 ? 'text-amber-700/70' : 'text-slate-400' }}">Refund due</p>
                                    <p class="mt-1 text-base font-bold {{ $paidCents > 0 ? 'text-amber-700' : 'text-slate-800' }}">{{ $reservation->currency }} {{ number_format($paidCents / 100, 2) }}</p>
                                </div>
                            @else
                                <div class="rounded-xl {{ $balanceCents > 0 ? 'bg-rose-50/70' : 'bg-slate-50' }} px-4 py-3">
                                    <p class="text-xs uppercase tracking-wide {{ $balanceCents > 0 ? 'text-rose-700/70' : 'text-slate-400' }}">Balance</p>
                                    <p class="mt-1 text-base font-bold {{ $balanceCents > 0 ? 'text-rose-700' : 'text-slate-800' }}">{{ $reservation->currency }} {{ number_format($balanceCents / 100, 2) }}</p>
                                </div>
                            @endif
                        </div>

                        @if ($payable && $totalCents > 0 && $balanceCents > 0)
                            @can('payments.record')
<form method="POST" action="{{ route('company.payments.store', $reservation) }}"
                                class="mt-5 grid grid-cols-1 gap-4 rounded-xl border border-slate-100 bg-slate-50/60 p-4 sm:grid-cols-2">
                                @csrf

                                <div>
                                    <label for="pay_amount" class="mb-1.5 block text-xs font-medium text-slate-500">Amount ({{ $reservation->currency }}) *</label>
                                    <input id="pay_amount" name="amount" type="number" step="0.01" min="0.01" max="{{ number_format($balanceCents / 100, 2, '.', '') }}"
                                        required value="{{ old('amount', number_format($balanceCents / 100, 2, '.', '')) }}" class="{{ $payInput }}">
                                    <p class="mt-1 text-xs text-slate-400">Up to the balance. Enter a smaller amount for a deposit or a part payment.</p>
                                </div>

                                <div>
                                    <label for="pay_method" class="mb-1.5 block text-xs font-medium text-slate-500">Method *</label>
                                    <select id="pay_method" name="method" required class="{{ $payInput }}">
                                        @foreach (\App\Models\Payment::methods() as $value => $text)
                                            <option value="{{ $value }}" @selected(old('method', 'cash') === $value)>{{ $text }}</option>
                                        @endforeach
                                    </select>
                                </div>

                                <div>
                                    <label for="pay_paid_on" class="mb-1.5 block text-xs font-medium text-slate-500">Payment date *</label>
                                    <input id="pay_paid_on" name="paid_on" type="date" required max="{{ $todayDate }}"
                                        value="{{ old('paid_on', $todayDate) }}" class="{{ $payInput }}">
                                </div>

                                <div>
                                    <label for="pay_reference" class="mb-1.5 block text-xs font-medium text-slate-500">Reference (UPI id, cheque no.)</label>
                                    <input id="pay_reference" name="reference" type="text" maxlength="100"
                                        value="{{ old('reference') }}" class="{{ $payInput }}">
                                </div>

                                <div class="sm:col-span-2">
                                    <label for="pay_notes" class="mb-1.5 block text-xs font-medium text-slate-500">Notes</label>
                                    <input id="pay_notes" name="notes" type="text" maxlength="500"
                                        value="{{ old('notes') }}" class="{{ $payInput }}" placeholder="e.g. Advance received at check-in">
                                </div>

                                <div class="sm:col-span-2">
                                    <button type="submit"
                                        class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
                                        Record Payment
                                    </button>
                                </div>
                            </form>
@endcan
                        @elseif ($isClosedBooking)
                            <p class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">
                                This reservation is {{ $reservation->status === 'cancelled' ? 'cancelled' : 'marked as no-show' }}, so new payments cannot be added.
                                @if ($paidCents > 0)
                                    Money is still held for it, record a refund below.
                                @endif
                            </p>
                        @elseif ($totalCents <= 0)
                            <p class="mt-5 rounded-xl bg-slate-50 px-4 py-3 text-sm text-slate-500">This reservation has no price (booked before pricing was added), so payments cannot be added.</p>
                        @else
                            <p class="mt-5 rounded-xl bg-emerald-50 px-4 py-3 text-sm font-medium text-emerald-700">This reservation is fully paid.</p>
                        @endif

                        {{-- Refund --}}
                        @if ($paidCents > 0 && auth()->user()->can('payments.refund'))
                            <details class="mt-4 rounded-xl border border-amber-100 bg-amber-50/40 p-4"
                                @if ($isClosedBooking || $errors->has('refund_amount') || $errors->has('refund_reason')) open @endif>
                                <summary class="cursor-pointer text-sm font-semibold text-amber-700">
                                    Record a refund (up to {{ $reservation->currency }} {{ number_format($paidCents / 100, 2) }})
                                </summary>

                                <form method="POST" action="{{ route('company.payments.refund', $reservation) }}"
                                    class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                                    @csrf

                                    <div>
                                        <label for="refund_amount" class="mb-1.5 block text-xs font-medium text-slate-500">Refund amount ({{ $reservation->currency }}) *</label>
                                        <input id="refund_amount" name="refund_amount" type="number" step="0.01" min="0.01"
                                            max="{{ number_format($paidCents / 100, 2, '.', '') }}" required
                                            value="{{ old('refund_amount', $isClosedBooking ? number_format($paidCents / 100, 2, '.', '') : '') }}"
                                            class="{{ $payInput }}">
                                    </div>

                                    <div>
                                        <label for="refund_method" class="mb-1.5 block text-xs font-medium text-slate-500">Refunded by *</label>
                                        <select id="refund_method" name="refund_method" required class="{{ $payInput }}">
                                            @foreach (\App\Models\Payment::methods() as $value => $text)
                                                <option value="{{ $value }}" @selected(old('refund_method', 'cash') === $value)>{{ $text }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div>
                                        <label for="refund_paid_on" class="mb-1.5 block text-xs font-medium text-slate-500">Refund date *</label>
                                        <input id="refund_paid_on" name="refund_paid_on" type="date" required max="{{ $todayDate }}"
                                            value="{{ old('refund_paid_on', $todayDate) }}" class="{{ $payInput }}">
                                    </div>

                                    <div>
                                        <label for="refund_reference" class="mb-1.5 block text-xs font-medium text-slate-500">Reference</label>
                                        <input id="refund_reference" name="refund_reference" type="text" maxlength="100"
                                            value="{{ old('refund_reference') }}" class="{{ $payInput }}">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <label for="refund_reason" class="mb-1.5 block text-xs font-medium text-slate-500">Reason *</label>
                                        <input id="refund_reason" name="refund_reason" type="text" maxlength="500" required
                                            value="{{ old('refund_reason') }}" class="{{ $payInput }}" placeholder="e.g. Booking cancelled by the guest">
                                    </div>

                                    <div class="sm:col-span-2">
                                        <button type="submit"
                                            class="rounded-xl bg-amber-50 px-6 py-2.5 text-sm font-semibold text-amber-700 ring-1 ring-amber-200 transition hover:bg-amber-100"
                                            onclick="return confirm('Record this refund?')">
                                            Record Refund
                                        </button>
                                    </div>
                                </form>
                            </details>
                        @endif

                        {{-- History --}}
                        @if ($reservation->payments->isNotEmpty())
                            <div class="mt-5 overflow-x-auto rounded-xl ring-1 ring-slate-100">
                                <table class="min-w-full divide-y divide-slate-100 text-sm">
                                    <thead class="bg-indigo-50/60">
                                        <tr>
                                            <th class="{{ $payTh }}">Date</th>
                                            <th class="{{ $payTh }}">Receipt</th>
                                            <th class="{{ $payTh }}">Method</th>
                                            <th class="{{ $payTh }} text-right">Amount</th>
                                            <th class="{{ $payTh }}"></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-slate-100">
                                        @foreach ($reservation->payments as $payment)
                                            <tr class="{{ $payment->isVoided() ? 'opacity-60' : '' }}">
                                                <td class="px-4 py-3 text-slate-700">{{ $payment->paid_on->format('d M Y') }}</td>
                                                <td class="px-4 py-3">
                                                    <a href="{{ route('company.payments.receipt', $payment) }}"
                                                        class="font-semibold text-slate-800 hover:text-indigo-700">{{ $payment->receipt_number }}</a>
                                                    @if ($payment->isRefund())
                                                        <span class="ml-1 rounded-full bg-amber-50 px-2 py-0.5 text-xs font-medium text-amber-700 ring-1 ring-amber-200">Refund</span>
                                                    @endif
                                                    @if ($payment->reference)
                                                        <div class="text-xs text-slate-400">Ref: {{ $payment->reference }}</div>
                                                    @endif
                                                    @if ($payment->notes)
                                                        <div class="text-xs text-slate-400">{{ $payment->notes }}</div>
                                                    @endif
                                                    @if ($payment->isVoided())
                                                        <div class="text-xs text-rose-600">Voided: {{ $payment->void_reason }}</div>
                                                    @endif
                                                </td>
                                                <td class="px-4 py-3 text-slate-600">{{ \App\Models\Payment::methods()[$payment->method] ?? $payment->method }}</td>
                                                <td class="px-4 py-3 text-right font-bold {{ $payment->isRefund() ? 'text-rose-600' : 'text-slate-900' }} {{ $payment->isVoided() ? 'line-through' : '' }}">
                                                    {{ $payment->isRefund() ? '-' : '' }}{{ $payment->currency }} {{ number_format((float) $payment->amount, 2) }}
                                                </td>
                                                <td class="px-4 py-3 text-right">
                                                    <div class="flex items-center justify-end gap-2">
                                                        <a href="{{ route('company.payments.receipt', $payment) }}"
                                                            class="rounded-lg bg-indigo-50 px-3 py-1 text-xs font-medium text-indigo-700 transition hover:bg-indigo-100">Receipt</a>

                                                        @if (! $payment->isVoided() && auth()->user()->can('payments.refund'))
                                                            <form method="POST" action="{{ route('company.payments.void', $payment) }}"
                                                                onsubmit="const reason = prompt('Reason for voiding this entry?'); if (!reason) { return false; } this.void_reason.value = reason; return true;">
                                                                @csrf
                                                                @method('PATCH')
                                                                <input type="hidden" name="void_reason" value="">
                                                                <button type="submit"
                                                                    class="rounded-lg bg-rose-50 px-3 py-1 text-xs font-medium text-rose-600 transition hover:bg-rose-100">Void</button>
                                                            </form>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>

                    <div class="rounded-2xl bg-amber-50/60 p-6 ring-1 ring-amber-100">
                        <h4 class="text-sm font-semibold text-amber-700">Notes</h4>
                        <p class="mt-3 whitespace-pre-line text-sm text-slate-700">{{ $reservation->notes ?: 'No notes added.' }}</p>
                    </div>

                    @if ($reservation->status === 'cancelled')
                        <div class="rounded-2xl bg-rose-50/70 p-6 ring-1 ring-rose-100">
                            <h4 class="text-sm font-semibold text-rose-700">Cancelled</h4>
                            <p class="mt-2 text-sm text-slate-700">
                                Cancelled on {{ $reservation->cancelled_at?->format('d M Y, H:i') }}.
                            </p>
                            <p class="mt-1 text-sm text-slate-600">
                                Reason: {{ $reservation->cancellation_reason ?: 'Not given' }}
                            </p>
                        </div>
                    @endif

                    @if ($reservation->status === 'no_show')
                        <div class="rounded-2xl bg-amber-50/70 p-6 ring-1 ring-amber-100">
                            <h4 class="text-sm font-semibold text-amber-700">No Show</h4>
                            <p class="mt-2 text-sm text-slate-700">
                                Marked as no-show on {{ $reservation->no_show_at?->format('d M Y, H:i') }}. The rooms were released.
                            </p>
                        </div>
                    @endif

                    {{-- Front desk actions --}}
                    @if ($reservation->canCheckIn() && auth()->user()->can('reservations.manage'))
                        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                            <h4 class="text-sm font-semibold text-indigo-700">Front desk</h4>
                            <p class="mt-1 text-sm text-slate-500">Check the guest in when they arrive, or mark the booking as no-show if they do not come.</p>

                            <div class="mt-4 flex flex-wrap gap-3">
                                <form method="POST" action="{{ route('company.reservations.check-in', $reservation) }}"
                                    onsubmit="return confirm('Check this guest in?')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="rounded-xl bg-emerald-50 px-5 py-2.5 text-sm font-semibold text-emerald-700 ring-1 ring-emerald-100 transition hover:bg-emerald-100">
                                        Check In
                                    </button>
                                </form>

                                <form method="POST" action="{{ route('company.reservations.no-show', $reservation) }}"
                                    onsubmit="return confirm('Mark this reservation as no-show? The rooms will be released.')">
                                    @csrf
                                    @method('PATCH')
                                    <button type="submit"
                                        class="rounded-xl bg-amber-50 px-5 py-2.5 text-sm font-semibold text-amber-700 ring-1 ring-amber-100 transition hover:bg-amber-100">
                                        Mark as No-show
                                    </button>
                                </form>
                            </div>
                        </div>
                    @endif

                    @if ($reservation->canCheckOut() && auth()->user()->can('reservations.manage'))
                        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                            <h4 class="text-sm font-semibold text-indigo-700">Front desk</h4>
                            <p class="mt-1 text-sm text-slate-500">
                                Guest checked in on {{ $reservation->checked_in_at?->format('d M Y, H:i') }}.
                                Check the guest out when they leave.
                            </p>

                            @php $coBalance = $reservation->balanceCents(); @endphp

                            @if ($coBalance > 0)
                                <div class="mt-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-100">
                                    A balance of <strong>{{ $reservation->currency }} {{ number_format($coBalance / 100, 2) }}</strong> is still unpaid.
                                    <a href="#payments-card" class="font-semibold underline">Collect the payment</a> before check-out.
                                </div>
                            @endif

                            <form method="POST" action="{{ route('company.reservations.check-out', $reservation) }}" class="mt-4"
                                data-balance="{{ $coBalance }}"
                                data-label="{{ $reservation->currency }} {{ number_format($coBalance / 100, 2) }}"
                                onsubmit="if (Number(this.dataset.balance) > 0) { if (!confirm('This guest still owes ' + this.dataset.label + '. Check out with the balance due?')) { return false; } this.allow_balance.value = '1'; return true; } return confirm('Check this guest out?');">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="allow_balance" value="0">
                                <button type="submit"
                                    class="rounded-xl bg-indigo-50 px-5 py-2.5 text-sm font-semibold text-indigo-700 ring-1 ring-indigo-100 transition hover:bg-indigo-100">
                                    Check Out
                                </button>
                            </form>
                        </div>
                    @endif

                    @if ($reservation->status === 'checked_out')
                        <div class="rounded-2xl bg-slate-50 p-6 ring-1 ring-slate-200">
                            <h4 class="text-sm font-semibold text-slate-700">Stay completed</h4>
                            <p class="mt-2 text-sm text-slate-600">
                                Checked in {{ $reservation->checked_in_at?->format('d M Y, H:i') }}
                                and checked out {{ $reservation->checked_out_at?->format('d M Y, H:i') }}.
                            </p>
                        </div>
                    @endif

                    @if ($reservation->isCancellable() && auth()->user()->can('reservations.manage'))
                        <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                            <h4 class="text-sm font-semibold text-rose-700">Cancel reservation</h4>
                            <p class="mt-1 text-sm text-slate-500">The rooms become available again for these dates.</p>

                            <form method="POST" action="{{ route('company.reservations.cancel', $reservation) }}" class="mt-4 space-y-3"
                                onsubmit="return confirm('Cancel this reservation?')">
                                @csrf
                                @method('PATCH')

                                <textarea name="cancellation_reason" rows="2" placeholder="Reason (optional)"
                                    class="w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-rose-300 focus:bg-white focus:ring-2 focus:ring-rose-100">{{ old('cancellation_reason') }}</textarea>

                                <button type="submit"
                                    class="rounded-xl bg-rose-50 px-5 py-2.5 text-sm font-semibold text-rose-600 ring-1 ring-rose-100 transition hover:bg-rose-100">
                                    Cancel Reservation
                                </button>
                            </form>
                        </div>
                    @endif

                    {{-- Status history --}}
                    <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                        <h4 class="text-sm font-semibold text-indigo-700">Status history</h4>

                        <ol class="mt-5 space-y-5">
                            @forelse ($reservation->statusHistories as $history)
                                <li class="flex gap-4">
                                    <span class="mt-1 h-3 w-3 shrink-0 rounded-full ring-4
                                        {{ match ($history->new_status) {
                                            'confirmed' => 'bg-sky-500 ring-sky-100',
                                            'checked_in' => 'bg-emerald-500 ring-emerald-100',
                                            'checked_out' => 'bg-slate-400 ring-slate-100',
                                            'cancelled' => 'bg-rose-500 ring-rose-100',
                                            'no_show' => 'bg-amber-500 ring-amber-100',
                                            default => 'bg-slate-400 ring-slate-100',
                                        } }}"></span>

                                    <div>
                                        <p class="text-sm font-semibold text-slate-800">
                                            @if ($history->old_status && $history->old_status === $history->new_status)
                                                Booking edited
                                                <span class="font-normal text-slate-500">
                                                    (stays {{ \App\Models\Reservation::statuses()[$history->new_status] ?? $history->new_status }})
                                                </span>
                                            @else
                                                @if ($history->old_status)
                                                    {{ \App\Models\Reservation::statuses()[$history->old_status] ?? $history->old_status }}
                                                    &rarr;
                                                @endif
                                                {{ \App\Models\Reservation::statuses()[$history->new_status] ?? $history->new_status }}
                                            @endif
                                        </p>
                                        <p class="text-xs text-slate-500">
                                            {{ $history->created_at->format('d M Y, H:i') }}
                                            @if ($history->user)
                                                by {{ $history->user->name }}
                                            @endif
                                        </p>
                                        @if ($history->note)
                                            <p class="mt-1 text-sm text-slate-600">{{ $history->note }}</p>
                                        @endif
                                    </div>
                                </li>
                            @empty
                                <li class="text-sm text-slate-500">No history yet.</li>
                            @endforelse
                        </ol>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
