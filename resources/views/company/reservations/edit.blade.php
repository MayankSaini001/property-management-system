@php
    $field = 'rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100';
    $label = 'mb-1.5 block text-xs font-medium text-slate-500';
    $extend = $mode === 'extend';
    $currency = $reservation->currency;
    $currentTotalCents = $reservation->totalCents();
    $today = now($property->timezone ?? config('app.timezone'))->toDateString();
    $currentRooms = $reservation->items->map(fn ($item) => $item->unit?->name)->filter()->implode(', ');
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Edit Reservation {{ $reservation->booking_reference }}</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            <a href="{{ route('company.reservations.show', $reservation) }}"
                class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; Back to reservation</a>

            {{-- Heading --}}
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">{{ $property->name }}</h3>
                    <p class="text-sm text-slate-500">
                        Now: {{ $reservation->check_in->format('d M') }} - {{ $reservation->check_out->format('d M Y') }},
                        rooms {{ $currentRooms }}, total {{ $currency }} {{ number_format($currentTotalCents / 100, 2) }},
                        paid {{ $currency }} {{ number_format($paidCents / 100, 2) }}
                    </p>
                </div>

                <span class="rounded-full px-4 py-1.5 text-sm font-semibold ring-1
                    {{ $extend ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-sky-50 text-sky-700 ring-sky-200' }}">
                    {{ \App\Models\Reservation::statuses()[$reservation->status] ?? $reservation->status }}
                </span>
            </div>

            <div class="rounded-xl bg-indigo-50 px-5 py-3 text-sm text-indigo-800 ring-1 ring-indigo-100">
                @if ($extend)
                    This guest is checked in. You can change the <strong>check-out date</strong> (extend or shorten the stay), the rate plan, the source and the notes. The rooms, the check-in date and the guests stay as they are.
                @else
                    You can change the dates, the rooms, the number of guests, the guest and the details. The price is worked out again with the rate plan, and the rooms of this booking are treated as free while you search.
                @endif
            </div>

            @if ($errors->any())
                <div class="rounded-2xl bg-rose-50 px-5 py-4 text-sm text-rose-800 ring-1 ring-rose-100">
                    <p class="font-semibold">The changes could not be saved:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Search (results update automatically when a field changes) --}}
            <form id="edit-search" method="GET" action="{{ route('company.reservations.edit', $reservation) }}"
                class="grid grid-cols-1 items-end gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100 md:grid-cols-2 xl:grid-cols-[1fr_1fr_0.8fr_0.8fr_1.4fr_auto]">

                <div>
                    <label for="check_in" class="{{ $label }}">Check-in</label>
                    <input id="check_in" name="check_in" type="date" min="{{ $today }}"
                        value="{{ $values['checkIn'] }}" @readonly($extend)
                        class="{{ $field }} w-full {{ $extend ? 'cursor-not-allowed opacity-70' : '' }}">
                </div>

                <div>
                    <label for="check_out" class="{{ $label }}">Check-out</label>
                    <input id="check_out" name="check_out" type="date" min="{{ $today }}"
                        value="{{ $values['checkOut'] }}" class="{{ $field }} w-full">
                </div>

                <div>
                    <label for="adults" class="{{ $label }}">Adults per room</label>
                    <input id="adults" name="adults" type="number" min="1" max="20"
                        value="{{ $values['adults'] }}" @readonly($extend)
                        class="{{ $field }} w-full {{ $extend ? 'cursor-not-allowed opacity-70' : '' }}">
                </div>

                <div>
                    <label for="children" class="{{ $label }}">Children per room</label>
                    <input id="children" name="children" type="number" min="0" max="20"
                        value="{{ $values['children'] }}" @readonly($extend)
                        class="{{ $field }} w-full {{ $extend ? 'cursor-not-allowed opacity-70' : '' }}">
                </div>

                <div>
                    <label for="rate_plan_id" class="{{ $label }}">Rate plan</label>
                    <select id="rate_plan_id" name="rate_plan_id" class="{{ $field }} w-full">
                        @foreach ($ratePlans as $plan)
                            <option value="{{ $plan->id }}" @selected($ratePlan && $ratePlan->id === $plan->id)>
                                {{ $plan->name }}{{ $plan->is_default ? ' (default)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit"
                        class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
                        Search
                    </button>
                    <span id="edit-loading" class="hidden text-xs font-medium text-indigo-500">Searching...</span>
                </div>
            </form>

            {{-- Results (replaced live) --}}
            <div id="edit-results" class="space-y-6 transition-opacity duration-150">

                @if (count($searchErrors) > 0)
                    <div class="rounded-2xl bg-rose-50 px-5 py-4 text-sm text-rose-800 ring-1 ring-rose-100">
                        <p class="font-semibold">Please check the search:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($searchErrors as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($search)
                    @php
                        $selected = array_map('intval', old('unit_ids', $currentUnitIds));
                        $groups = $search['available']->groupBy('room_type_id');
                    @endphp

                    <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
                        <span class="rounded-full bg-sky-50 px-3 py-1 text-sm font-medium text-sky-700">
                            {{ $search['check_in']->format('d M') }} - {{ $search['check_out']->format('d M Y') }}
                            ({{ $search['nights'] }} night{{ $search['nights'] > 1 ? 's' : '' }})
                        </span>
                        <span class="rounded-full bg-violet-50 px-3 py-1 text-sm font-medium text-violet-700">
                            {{ $search['adults'] }} adult{{ $search['adults'] > 1 ? 's' : '' }}
                            @if ($search['children'] > 0)
                                + {{ $search['children'] }} child{{ $search['children'] > 1 ? 'ren' : '' }}
                            @endif
                            per room
                        </span>
                        @if ($ratePlan)
                            <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-medium text-amber-700">Rate plan: {{ $ratePlan->name }}</span>
                        @endif
                    </div>

                    @if ($unavailableCurrent->isNotEmpty())
                        <div class="rounded-2xl bg-amber-50 px-5 py-4 text-sm text-amber-800 ring-1 ring-amber-100">
                            <p class="font-semibold">
                                {{ $unavailableCurrent->count() === 1 ? 'A room of this booking' : 'Some rooms of this booking' }}
                                cannot be kept for these dates:
                            </p>
                            <ul class="mt-1 list-disc pl-5">
                                @foreach ($unavailableCurrent as $unit)
                                    <li>{{ $unit->name }} - {{ $unit->reason ?? 'not available' }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (! $ratePlan)
                        <div class="rounded-2xl bg-amber-50 px-6 py-10 text-center ring-1 ring-amber-100">
                            <p class="text-sm font-semibold text-amber-800">This property has no active rate plan, so the rooms have no price.</p>
                            <a href="{{ route('company.rate-plans.create', ['property_id' => $property->id]) }}"
                                class="mt-1 inline-block text-sm font-semibold text-amber-900 underline">Create a rate plan</a>
                        </div>
                    @elseif ($extend && $unavailableCurrent->isNotEmpty())
                        <div class="rounded-2xl bg-rose-50 px-6 py-10 text-center ring-1 ring-rose-100">
                            <p class="text-sm font-semibold text-rose-800">The stay cannot be changed to this check-out date.</p>
                            <p class="mt-1 text-sm text-rose-700">Choose another check-out date.</p>
                        </div>
                    @elseif ($search['available']->isEmpty())
                        <div class="rounded-2xl bg-amber-50 px-6 py-10 text-center ring-1 ring-amber-100">
                            <p class="text-sm font-semibold text-amber-800">No rooms are available for these dates.</p>
                            <p class="mt-1 text-sm text-amber-700">Try different dates or fewer guests.</p>
                        </div>
                    @else
                        <form id="edit-form" method="POST" action="{{ route('company.reservations.update', $reservation) }}" class="space-y-6">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="check_in" value="{{ $search['check_in']->toDateString() }}">
                            <input type="hidden" name="check_out" value="{{ $search['check_out']->toDateString() }}">
                            <input type="hidden" name="adults" value="{{ $search['adults'] }}">
                            <input type="hidden" name="children" value="{{ $search['children'] }}">
                            <input type="hidden" name="rate_plan_id" value="{{ $ratePlan->id }}">

                            {{-- Rooms --}}
                            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                                <h4 class="text-sm font-semibold text-indigo-700">{{ $extend ? 'Rooms of this booking' : 'Select rooms' }}</h4>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $extend ? 'The rooms cannot be changed while the guest is checked in.' : 'Rooms of this booking are marked already. You can select more than one.' }}
                                </p>

                                <div class="mt-4 space-y-5">
                                    @foreach ($groups as $units)
                                        @php $first = $units->first(); @endphp

                                        @if ($extend)
                                            @php $units = $units->filter(fn ($unit) => in_array((int) $unit->id, $currentUnitIds, true)); @endphp
                                        @endif

                                        @continue($units->isEmpty())

                                        <div>
                                            @if ($property->type === 'hotel')
                                                <p class="mb-2 text-sm font-medium text-slate-600">
                                                    {{ $first->roomType?->name ?? 'Room' }}
                                                    <span class="text-xs text-slate-400">(capacity {{ $first->capacity }})</span>
                                                </p>
                                            @endif

                                            <div class="flex flex-wrap gap-3">
                                                @foreach ($units as $unit)
                                                    @php $quote = $quotes[$unit->id] ?? null; @endphp

                                                    @if ($extend)
                                                        <input type="hidden" name="unit_ids[]" value="{{ $unit->id }}">
                                                        <span class="fixed-room block rounded-xl bg-indigo-600 px-5 py-2.5 text-center text-sm font-semibold text-white"
                                                            data-total="{{ $quote['total'] ?? 0 }}">
                                                            {{ $unit->name }}
                                                            <span class="block text-xs font-medium opacity-80">{{ $currency }} {{ number_format((float) ($quote['total'] ?? 0), 2) }}</span>
                                                        </span>
                                                    @elseif ($quote)
                                                        <label class="cursor-pointer">
                                                            <input type="checkbox" name="unit_ids[]" value="{{ $unit->id }}"
                                                                data-total="{{ $quote['total'] }}"
                                                                class="peer sr-only" @checked(in_array((int) $unit->id, $selected, true))>
                                                            <span class="block rounded-xl bg-indigo-50 px-5 py-2.5 text-center text-sm font-semibold text-indigo-700 ring-1 ring-indigo-100 transition hover:bg-indigo-100 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:ring-indigo-600">
                                                                {{ $unit->name }}
                                                                <span class="block text-xs font-medium opacity-80">
                                                                    {{ $currency }} {{ number_format((float) $quote['total'], 2) }}
                                                                </span>
                                                            </span>
                                                        </label>
                                                    @else
                                                        <span class="block cursor-not-allowed rounded-xl bg-slate-100 px-5 py-2.5 text-center text-sm font-semibold text-slate-400 ring-1 ring-slate-200"
                                                            title="No price is set for this room in the rate plan">
                                                            {{ $unit->name }}
                                                            <span class="block text-xs font-medium">No price</span>
                                                        </span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Guest and details --}}
                            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                                <h4 class="text-sm font-semibold text-indigo-700">Guest and booking details</h4>

                                <div class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-2">
                                    <div>
                                        <label for="guest_id" class="{{ $label }}">Guest *</label>
                                        @if ($extend)
                                            <input type="hidden" name="guest_id" value="{{ $reservation->guest_id }}">
                                            <p class="rounded-xl bg-slate-50 px-4 py-2.5 text-sm font-medium text-slate-700">
                                                {{ $reservation->guest?->fullName() }}
                                            </p>
                                        @else
                                            <select id="guest_id" name="guest_id" required class="{{ $field }} w-full">
                                                @foreach ($guests as $guest)
                                                    <option value="{{ $guest->id }}" @selected((int) old('guest_id', $reservation->guest_id) === $guest->id)>
                                                        {{ $guest->fullName() }} - {{ $guest->phone ?: $guest->email }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </div>

                                    <div>
                                        <label for="source" class="{{ $label }}">Booking Source *</label>
                                        <select id="source" name="source" required class="{{ $field }} w-full">
                                            @foreach (\App\Models\Reservation::sources() as $value => $text)
                                                <option value="{{ $value }}" @selected(old('source', $reservation->source) === $value)>{{ $text }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="md:col-span-2">
                                        <label for="notes" class="{{ $label }}">Notes</label>
                                        <textarea id="notes" name="notes" rows="3" class="{{ $field }} w-full">{{ old('notes', $reservation->notes) }}</textarea>
                                    </div>
                                </div>
                            </div>

                            {{-- Totals --}}
                            <div id="edit-total" data-currency="{{ $currency }}" data-paid="{{ $paidCents }}" data-current="{{ $currentTotalCents }}"
                                class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-indigo-50 px-6 py-5 ring-1 ring-indigo-100">
                                <div class="space-y-1 text-sm text-indigo-900">
                                    <p>Current total: <strong>{{ $currency }} {{ number_format($currentTotalCents / 100, 2) }}</strong></p>
                                    <p>New total: <strong id="edit-new-total" class="text-base">{{ $currency }} 0.00</strong>
                                        <span id="edit-diff" class="text-xs"></span></p>
                                    <p>Already paid (net): <strong>{{ $currency }} {{ number_format($paidCents / 100, 2) }}</strong></p>
                                    <p id="edit-warning" class="hidden font-semibold text-rose-700">
                                        The new total is less than the money already received. Record a refund on the reservation page first.
                                    </p>
                                </div>

                                <button id="edit-submit" type="submit"
                                    class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600 disabled:cursor-not-allowed disabled:opacity-50">
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    @endif
                @endif
            </div>

        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('edit-search');
            const results = document.getElementById('edit-results');
            const loading = document.getElementById('edit-loading');
            const checkIn = document.getElementById('check_in');
            const checkOut = document.getElementById('check_out');
            let timer = null;
            let controller = null;

            function ready() {
                return ['check_in', 'check_out', 'adults'].every(function (name) {
                    return form.elements[name].value;
                });
            }

            function buildUrl() {
                const params = new URLSearchParams(new FormData(form));

                Array.from(params.keys()).forEach(function (key) {
                    if (!params.get(key)) {
                        params.delete(key);
                    }
                });

                const query = params.toString();

                return form.action + (query ? '?' + query : '');
            }

            function format(cents) {
                return (cents / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            // New total of the selected rooms, added in paise / cents, compared with the money already received.
            function updateTotal() {
                const box = document.getElementById('edit-total');

                if (!box) {
                    return;
                }

                let cents = 0;

                document.querySelectorAll('#edit-results input[type="checkbox"][name="unit_ids[]"]:checked, #edit-results .fixed-room')
                    .forEach(function (element) {
                        cents += Math.round(parseFloat(element.dataset.total || '0') * 100);
                    });

                const paid = parseInt(box.dataset.paid, 10) || 0;
                const current = parseInt(box.dataset.current, 10) || 0;
                const diff = cents - current;

                document.getElementById('edit-new-total').textContent = box.dataset.currency + ' ' + format(cents);
                document.getElementById('edit-diff').textContent =
                    diff === 0 ? '(no change)' : '(' + (diff > 0 ? '+' : '-') + format(Math.abs(diff)) + ')';

                const tooLow = cents < paid;

                document.getElementById('edit-warning').classList.toggle('hidden', !tooLow);
                document.getElementById('edit-submit').disabled = tooLow || cents === 0;
            }

            function load() {
                if (!ready()) {
                    return;
                }

                const url = buildUrl();

                if (controller) {
                    controller.abort();
                }
                controller = new AbortController();

                results.classList.add('opacity-50');
                loading.classList.remove('hidden');

                fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                })
                    .then(function (response) { return response.text(); })
                    .then(function (html) {
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const fresh = doc.getElementById('edit-results');

                        if (fresh) {
                            results.innerHTML = fresh.innerHTML;
                            updateTotal();
                        }

                        history.replaceState(null, '', url);
                        results.classList.remove('opacity-50');
                        loading.classList.add('hidden');
                    })
                    .catch(function (error) {
                        if (error.name !== 'AbortError') {
                            window.location = url;
                        }
                    });
            }

            // Check-out is always at least one day after check-in.
            function syncDates() {
                if (!checkIn.value) {
                    return;
                }

                const next = new Date(checkIn.value + 'T00:00:00Z');
                next.setUTCDate(next.getUTCDate() + 1);
                const min = next.toISOString().slice(0, 10);

                checkOut.min = min;

                if (!checkOut.value || checkOut.value < min) {
                    checkOut.value = min;
                }
            }

            function schedule(event) {
                if (event && event.target === checkIn) {
                    syncDates();
                }

                clearTimeout(timer);
                timer = setTimeout(load, 350);
            }

            form.addEventListener('input', schedule);
            form.addEventListener('change', schedule);

            form.addEventListener('submit', function (event) {
                if (ready()) {
                    event.preventDefault();
                    load();
                }
            });

            results.addEventListener('change', function (event) {
                if (event.target && event.target.name === 'unit_ids[]') {
                    updateTotal();
                }
            });

            syncDates();
            updateTotal();
        })();
    </script>
</x-app-layout>
@php
    $field = 'rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100';
    $label = 'mb-1.5 block text-xs font-medium text-slate-500';
    $extend = $mode === 'extend';
    $currency = $reservation->currency;
    $currentTotalCents = $reservation->totalCents();
    $today = now($property->timezone ?? config('app.timezone'))->toDateString();
    $currentRooms = $reservation->items->map(fn ($item) => $item->unit?->name)->filter()->implode(', ');
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Edit Reservation {{ $reservation->booking_reference }}</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            <a href="{{ route('company.reservations.show', $reservation) }}"
                class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; Back to reservation</a>

            {{-- Heading --}}
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <div>
                    <h3 class="text-lg font-semibold text-slate-900">{{ $property->name }}</h3>
                    <p class="text-sm text-slate-500">
                        Now: {{ $reservation->check_in->format('d M') }} - {{ $reservation->check_out->format('d M Y') }},
                        rooms {{ $currentRooms }}, total {{ $currency }} {{ number_format($currentTotalCents / 100, 2) }},
                        paid {{ $currency }} {{ number_format($paidCents / 100, 2) }}
                    </p>
                </div>

                <span class="rounded-full px-4 py-1.5 text-sm font-semibold ring-1
                    {{ $extend ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-sky-50 text-sky-700 ring-sky-200' }}">
                    {{ \App\Models\Reservation::statuses()[$reservation->status] ?? $reservation->status }}
                </span>
            </div>

            <div class="rounded-xl bg-indigo-50 px-5 py-3 text-sm text-indigo-800 ring-1 ring-indigo-100">
                @if ($extend)
                    This guest is checked in. You can change the <strong>check-out date</strong> (extend or shorten the stay), the rate plan, the source and the notes. The rooms, the check-in date and the guests stay as they are.
                @else
                    You can change the dates, the rooms, the number of guests, the guest and the details. The price is worked out again with the rate plan, and the rooms of this booking are treated as free while you search.
                @endif
            </div>

            @if ($errors->any())
                <div class="rounded-2xl bg-rose-50 px-5 py-4 text-sm text-rose-800 ring-1 ring-rose-100">
                    <p class="font-semibold">The changes could not be saved:</p>
                    <ul class="mt-1 list-disc pl-5">
                        @foreach ($errors->all() as $message)
                            <li>{{ $message }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            {{-- Search (results update automatically when a field changes) --}}
            <form id="edit-search" method="GET" action="{{ route('company.reservations.edit', $reservation) }}"
                class="grid grid-cols-1 items-end gap-4 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100 md:grid-cols-2 xl:grid-cols-[1fr_1fr_0.8fr_0.8fr_1.4fr_auto]">

                <div>
                    <label for="check_in" class="{{ $label }}">Check-in</label>
                    <input id="check_in" name="check_in" type="date" min="{{ $today }}"
                        value="{{ $values['checkIn'] }}" @readonly($extend)
                        class="{{ $field }} w-full {{ $extend ? 'cursor-not-allowed opacity-70' : '' }}">
                </div>

                <div>
                    <label for="check_out" class="{{ $label }}">Check-out</label>
                    <input id="check_out" name="check_out" type="date" min="{{ $today }}"
                        value="{{ $values['checkOut'] }}" class="{{ $field }} w-full">
                </div>

                <div>
                    <label for="adults" class="{{ $label }}">Adults per room</label>
                    <input id="adults" name="adults" type="number" min="1" max="20"
                        value="{{ $values['adults'] }}" @readonly($extend)
                        class="{{ $field }} w-full {{ $extend ? 'cursor-not-allowed opacity-70' : '' }}">
                </div>

                <div>
                    <label for="children" class="{{ $label }}">Children per room</label>
                    <input id="children" name="children" type="number" min="0" max="20"
                        value="{{ $values['children'] }}" @readonly($extend)
                        class="{{ $field }} w-full {{ $extend ? 'cursor-not-allowed opacity-70' : '' }}">
                </div>

                <div>
                    <label for="rate_plan_id" class="{{ $label }}">Rate plan</label>
                    <select id="rate_plan_id" name="rate_plan_id" class="{{ $field }} w-full">
                        @foreach ($ratePlans as $plan)
                            <option value="{{ $plan->id }}" @selected($ratePlan && $ratePlan->id === $plan->id)>
                                {{ $plan->name }}{{ $plan->is_default ? ' (default)' : '' }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div class="flex items-center gap-3">
                    <button type="submit"
                        class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
                        Search
                    </button>
                    <span id="edit-loading" class="hidden text-xs font-medium text-indigo-500">Searching...</span>
                </div>
            </form>

            {{-- Results (replaced live) --}}
            <div id="edit-results" class="space-y-6 transition-opacity duration-150">

                @if (count($searchErrors) > 0)
                    <div class="rounded-2xl bg-rose-50 px-5 py-4 text-sm text-rose-800 ring-1 ring-rose-100">
                        <p class="font-semibold">Please check the search:</p>
                        <ul class="mt-1 list-disc pl-5">
                            @foreach ($searchErrors as $message)
                                <li>{{ $message }}</li>
                            @endforeach
                        </ul>
                    </div>
                @elseif ($search)
                    @php
                        $selected = array_map('intval', old('unit_ids', $currentUnitIds));
                        $groups = $search['available']->groupBy('room_type_id');
                    @endphp

                    <div class="flex flex-wrap items-center gap-3 rounded-2xl bg-white p-5 shadow-sm ring-1 ring-slate-100">
                        <span class="rounded-full bg-sky-50 px-3 py-1 text-sm font-medium text-sky-700">
                            {{ $search['check_in']->format('d M') }} - {{ $search['check_out']->format('d M Y') }}
                            ({{ $search['nights'] }} night{{ $search['nights'] > 1 ? 's' : '' }})
                        </span>
                        <span class="rounded-full bg-violet-50 px-3 py-1 text-sm font-medium text-violet-700">
                            {{ $search['adults'] }} adult{{ $search['adults'] > 1 ? 's' : '' }}
                            @if ($search['children'] > 0)
                                + {{ $search['children'] }} child{{ $search['children'] > 1 ? 'ren' : '' }}
                            @endif
                            per room
                        </span>
                        @if ($ratePlan)
                            <span class="rounded-full bg-amber-50 px-3 py-1 text-sm font-medium text-amber-700">Rate plan: {{ $ratePlan->name }}</span>
                        @endif
                    </div>

                    @if ($unavailableCurrent->isNotEmpty())
                        <div class="rounded-2xl bg-amber-50 px-5 py-4 text-sm text-amber-800 ring-1 ring-amber-100">
                            <p class="font-semibold">
                                {{ $unavailableCurrent->count() === 1 ? 'A room of this booking' : 'Some rooms of this booking' }}
                                cannot be kept for these dates:
                            </p>
                            <ul class="mt-1 list-disc pl-5">
                                @foreach ($unavailableCurrent as $unit)
                                    <li>{{ $unit->name }} - {{ $unit->reason ?? 'not available' }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if (! $ratePlan)
                        <div class="rounded-2xl bg-amber-50 px-6 py-10 text-center ring-1 ring-amber-100">
                            <p class="text-sm font-semibold text-amber-800">This property has no active rate plan, so the rooms have no price.</p>
                            <a href="{{ route('company.rate-plans.create', ['property_id' => $property->id]) }}"
                                class="mt-1 inline-block text-sm font-semibold text-amber-900 underline">Create a rate plan</a>
                        </div>
                    @elseif ($extend && $unavailableCurrent->isNotEmpty())
                        <div class="rounded-2xl bg-rose-50 px-6 py-10 text-center ring-1 ring-rose-100">
                            <p class="text-sm font-semibold text-rose-800">The stay cannot be changed to this check-out date.</p>
                            <p class="mt-1 text-sm text-rose-700">Choose another check-out date.</p>
                        </div>
                    @elseif ($search['available']->isEmpty())
                        <div class="rounded-2xl bg-amber-50 px-6 py-10 text-center ring-1 ring-amber-100">
                            <p class="text-sm font-semibold text-amber-800">No rooms are available for these dates.</p>
                            <p class="mt-1 text-sm text-amber-700">Try different dates or fewer guests.</p>
                        </div>
                    @else
                        <form id="edit-form" method="POST" action="{{ route('company.reservations.update', $reservation) }}" class="space-y-6">
                            @csrf
                            @method('PUT')
                            <input type="hidden" name="check_in" value="{{ $search['check_in']->toDateString() }}">
                            <input type="hidden" name="check_out" value="{{ $search['check_out']->toDateString() }}">
                            <input type="hidden" name="adults" value="{{ $search['adults'] }}">
                            <input type="hidden" name="children" value="{{ $search['children'] }}">
                            <input type="hidden" name="rate_plan_id" value="{{ $ratePlan->id }}">

                            {{-- Rooms --}}
                            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                                <h4 class="text-sm font-semibold text-indigo-700">{{ $extend ? 'Rooms of this booking' : 'Select rooms' }}</h4>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $extend ? 'The rooms cannot be changed while the guest is checked in.' : 'Rooms of this booking are marked already. You can select more than one.' }}
                                </p>

                                <div class="mt-4 space-y-5">
                                    @foreach ($groups as $units)
                                        @php $first = $units->first(); @endphp

                                        @if ($extend)
                                            @php $units = $units->filter(fn ($unit) => in_array((int) $unit->id, $currentUnitIds, true)); @endphp
                                        @endif

                                        @continue($units->isEmpty())

                                        <div>
                                            @if ($property->type === 'hotel')
                                                <p class="mb-2 text-sm font-medium text-slate-600">
                                                    {{ $first->roomType?->name ?? 'Room' }}
                                                    <span class="text-xs text-slate-400">(capacity {{ $first->capacity }})</span>
                                                </p>
                                            @endif

                                            <div class="flex flex-wrap gap-3">
                                                @foreach ($units as $unit)
                                                    @php $quote = $quotes[$unit->id] ?? null; @endphp

                                                    @if ($extend)
                                                        <input type="hidden" name="unit_ids[]" value="{{ $unit->id }}">
                                                        <span class="fixed-room block rounded-xl bg-indigo-600 px-5 py-2.5 text-center text-sm font-semibold text-white"
                                                            data-total="{{ $quote['total'] ?? 0 }}">
                                                            {{ $unit->name }}
                                                            <span class="block text-xs font-medium opacity-80">{{ $currency }} {{ number_format((float) ($quote['total'] ?? 0), 2) }}</span>
                                                        </span>
                                                    @elseif ($quote)
                                                        <label class="cursor-pointer">
                                                            <input type="checkbox" name="unit_ids[]" value="{{ $unit->id }}"
                                                                data-total="{{ $quote['total'] }}"
                                                                class="peer sr-only" @checked(in_array((int) $unit->id, $selected, true))>
                                                            <span class="block rounded-xl bg-indigo-50 px-5 py-2.5 text-center text-sm font-semibold text-indigo-700 ring-1 ring-indigo-100 transition hover:bg-indigo-100 peer-checked:bg-indigo-600 peer-checked:text-white peer-checked:ring-indigo-600">
                                                                {{ $unit->name }}
                                                                <span class="block text-xs font-medium opacity-80">
                                                                    {{ $currency }} {{ number_format((float) $quote['total'], 2) }}
                                                                </span>
                                                            </span>
                                                        </label>
                                                    @else
                                                        <span class="block cursor-not-allowed rounded-xl bg-slate-100 px-5 py-2.5 text-center text-sm font-semibold text-slate-400 ring-1 ring-slate-200"
                                                            title="No price is set for this room in the rate plan">
                                                            {{ $unit->name }}
                                                            <span class="block text-xs font-medium">No price</span>
                                                        </span>
                                                    @endif
                                                @endforeach
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            </div>

                            {{-- Guest and details --}}
                            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                                <h4 class="text-sm font-semibold text-indigo-700">Guest and booking details</h4>

                                <div class="mt-4 grid grid-cols-1 gap-5 md:grid-cols-2">
                                    <div>
                                        <label for="guest_id" class="{{ $label }}">Guest *</label>
                                        @if ($extend)
                                            <input type="hidden" name="guest_id" value="{{ $reservation->guest_id }}">
                                            <p class="rounded-xl bg-slate-50 px-4 py-2.5 text-sm font-medium text-slate-700">
                                                {{ $reservation->guest?->fullName() }}
                                            </p>
                                        @else
                                            <select id="guest_id" name="guest_id" required class="{{ $field }} w-full">
                                                @foreach ($guests as $guest)
                                                    <option value="{{ $guest->id }}" @selected((int) old('guest_id', $reservation->guest_id) === $guest->id)>
                                                        {{ $guest->fullName() }} - {{ $guest->phone ?: $guest->email }}
                                                    </option>
                                                @endforeach
                                            </select>
                                        @endif
                                    </div>

                                    <div>
                                        <label for="source" class="{{ $label }}">Booking Source *</label>
                                        <select id="source" name="source" required class="{{ $field }} w-full">
                                            @foreach (\App\Models\Reservation::sources() as $value => $text)
                                                <option value="{{ $value }}" @selected(old('source', $reservation->source) === $value)>{{ $text }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    <div class="md:col-span-2">
                                        <label for="notes" class="{{ $label }}">Notes</label>
                                        <textarea id="notes" name="notes" rows="3" class="{{ $field }} w-full">{{ old('notes', $reservation->notes) }}</textarea>
                                    </div>
                                </div>
                            </div>

                            {{-- Totals --}}
                            <div id="edit-total" data-currency="{{ $currency }}" data-paid="{{ $paidCents }}" data-current="{{ $currentTotalCents }}"
                                class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-indigo-50 px-6 py-5 ring-1 ring-indigo-100">
                                <div class="space-y-1 text-sm text-indigo-900">
                                    <p>Current total: <strong>{{ $currency }} {{ number_format($currentTotalCents / 100, 2) }}</strong></p>
                                    <p>New total: <strong id="edit-new-total" class="text-base">{{ $currency }} 0.00</strong>
                                        <span id="edit-diff" class="text-xs"></span></p>
                                    <p>Already paid (net): <strong>{{ $currency }} {{ number_format($paidCents / 100, 2) }}</strong></p>
                                    <p id="edit-warning" class="hidden font-semibold text-rose-700">
                                        The new total is less than the money already received. Record a refund on the reservation page first.
                                    </p>
                                </div>

                                <button id="edit-submit" type="submit"
                                    class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600 disabled:cursor-not-allowed disabled:opacity-50">
                                    Save Changes
                                </button>
                            </div>
                        </form>
                    @endif
                @endif
            </div>

        </div>
    </div>

    <script>
        (function () {
            const form = document.getElementById('edit-search');
            const results = document.getElementById('edit-results');
            const loading = document.getElementById('edit-loading');
            const checkIn = document.getElementById('check_in');
            const checkOut = document.getElementById('check_out');
            let timer = null;
            let controller = null;

            function ready() {
                return ['check_in', 'check_out', 'adults'].every(function (name) {
                    return form.elements[name].value;
                });
            }

            function buildUrl() {
                const params = new URLSearchParams(new FormData(form));

                Array.from(params.keys()).forEach(function (key) {
                    if (!params.get(key)) {
                        params.delete(key);
                    }
                });

                const query = params.toString();

                return form.action + (query ? '?' + query : '');
            }

            function format(cents) {
                return (cents / 100).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
            }

            // New total of the selected rooms, added in paise / cents, compared with the money already received.
            function updateTotal() {
                const box = document.getElementById('edit-total');

                if (!box) {
                    return;
                }

                let cents = 0;

                document.querySelectorAll('#edit-results input[type="checkbox"][name="unit_ids[]"]:checked, #edit-results .fixed-room')
                    .forEach(function (element) {
                        cents += Math.round(parseFloat(element.dataset.total || '0') * 100);
                    });

                const paid = parseInt(box.dataset.paid, 10) || 0;
                const current = parseInt(box.dataset.current, 10) || 0;
                const diff = cents - current;

                document.getElementById('edit-new-total').textContent = box.dataset.currency + ' ' + format(cents);
                document.getElementById('edit-diff').textContent =
                    diff === 0 ? '(no change)' : '(' + (diff > 0 ? '+' : '-') + format(Math.abs(diff)) + ')';

                const tooLow = cents < paid;

                document.getElementById('edit-warning').classList.toggle('hidden', !tooLow);
                document.getElementById('edit-submit').disabled = tooLow || cents === 0;
            }

            function load() {
                if (!ready()) {
                    return;
                }

                const url = buildUrl();

                if (controller) {
                    controller.abort();
                }
                controller = new AbortController();

                results.classList.add('opacity-50');
                loading.classList.remove('hidden');

                fetch(url, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    signal: controller.signal,
                })
                    .then(function (response) { return response.text(); })
                    .then(function (html) {
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const fresh = doc.getElementById('edit-results');

                        if (fresh) {
                            results.innerHTML = fresh.innerHTML;
                            updateTotal();
                        }

                        history.replaceState(null, '', url);
                        results.classList.remove('opacity-50');
                        loading.classList.add('hidden');
                    })
                    .catch(function (error) {
                        if (error.name !== 'AbortError') {
                            window.location = url;
                        }
                    });
            }

            // Check-out is always at least one day after check-in.
            function syncDates() {
                if (!checkIn.value) {
                    return;
                }

                const next = new Date(checkIn.value + 'T00:00:00Z');
                next.setUTCDate(next.getUTCDate() + 1);
                const min = next.toISOString().slice(0, 10);

                checkOut.min = min;

                if (!checkOut.value || checkOut.value < min) {
                    checkOut.value = min;
                }
            }

            function schedule(event) {
                if (event && event.target === checkIn) {
                    syncDates();
                }

                clearTimeout(timer);
                timer = setTimeout(load, 350);
            }

            form.addEventListener('input', schedule);
            form.addEventListener('change', schedule);

            form.addEventListener('submit', function (event) {
                if (ready()) {
                    event.preventDefault();
                    load();
                }
            });

            results.addEventListener('change', function (event) {
                if (event.target && event.target.name === 'unit_ids[]') {
                    updateTotal();
                }
            });

            syncDates();
            updateTotal();
        })();
    </script>
</x-app-layout>
