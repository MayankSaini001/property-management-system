@php
    $field = 'rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100';
    $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-900/60';
    $navBtn = 'rounded-xl bg-white px-3 py-2 text-sm font-medium text-slate-600 shadow-sm ring-1 ring-slate-200 transition hover:bg-indigo-50 hover:text-indigo-700';
    $actBtn = 'rounded-lg px-3 py-1.5 text-xs font-semibold transition';

    $statusStyles = [
        'confirmed' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'checked_in' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'checked_out' => 'bg-slate-100 text-slate-600 ring-slate-200',
    ];
    $payStyles = [
        'not_priced' => 'bg-slate-100 text-slate-600 ring-slate-200',
        'unpaid' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'partial' => 'bg-amber-50 text-amber-700 ring-amber-200',
        'paid' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
    ];

    $tabs = ['arrivals' => 'Arrivals', 'departures' => 'Departures', 'in_house' => 'In House'];
    $tabCounts = [
        'arrivals' => $counts['arrivals_total'],
        'departures' => $counts['departures_total'],
        'in_house' => $counts['in_house'],
    ];

    $todayString = $today->toDateString();
    $isToday = $date->equalTo($today);
    $returnTo = request()->fullUrl();

    $link = function (array $params) use ($selected, $date, $tab) {
        return route('company.front-desk.index', array_merge(array_filter([
            'property_id' => $selected?->id,
            'date' => $date->toDateString(),
            'tab' => $tab,
        ]), $params));
    };

    $listBalanceCents = $reservations->sum(function ($reservation) {
        return $reservation->balanceCents();
    });
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Front Desk</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            {{-- Heading and controls --}}
            <div class="space-y-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <div class="flex flex-wrap items-center justify-between gap-4">
                    <div class="flex items-center gap-4">
                        <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7M3 7h2m14 10h2M3 17h2M19 7h2" />
                            </svg>
                        </span>
                        <div>
                            <h3 class="text-lg font-semibold text-slate-900">{{ $date->format('l, d F Y') }}</h3>
                            <p class="text-sm text-slate-500">
                                {{ $selected?->name ?? 'All properties' }}
                                @if ($isToday) - today @endif
                            </p>
                        </div>
                    </div>

                    <a href="{{ route('company.reservations.create', array_filter(['property_id' => $selected?->id])) }}"
                        class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
                        + New Reservation
                    </a>
                </div>

                <form method="GET" action="{{ route('company.front-desk.index') }}" class="flex flex-wrap items-end gap-4">
                    <input type="hidden" name="tab" value="{{ $tab }}">

                    <div class="w-full sm:w-64">
                        <label for="property_id" class="mb-1.5 block text-xs font-medium text-slate-500">Property</label>
                        <select id="property_id" name="property_id" onchange="this.form.submit()" class="{{ $field }} w-full">
                            <option value="">All properties</option>
                            @foreach ($properties as $property)
                                <option value="{{ $property->id }}" @selected($selected && $selected->id === $property->id)>{{ $property->name }}</option>
                            @endforeach
                        </select>
                    </div>

                    <div>
                        <label for="date" class="mb-1.5 block text-xs font-medium text-slate-500">Date</label>
                        <input id="date" name="date" type="date" value="{{ $date->toDateString() }}"
                            onchange="this.form.submit()" class="{{ $field }}">
                    </div>

                    <div class="flex items-center gap-2">
                        <a href="{{ $link(['date' => $date->copy()->subDay()->toDateString()]) }}" class="{{ $navBtn }}">&larr; Previous day</a>
                        <a href="{{ $link(['date' => $todayString]) }}" class="{{ $navBtn }}">Today</a>
                        <a href="{{ $link(['date' => $date->copy()->addDay()->toDateString()]) }}" class="{{ $navBtn }}">Next day &rarr;</a>
                    </div>
                </form>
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

            {{-- Summary cards --}}
            <div class="grid grid-cols-2 gap-4 lg:grid-cols-4">
                <div class="rounded-2xl bg-sky-50/70 p-5 ring-1 ring-sky-100">
                    <p class="text-xs font-medium uppercase tracking-wide text-sky-700/80">Arrivals</p>
                    <p class="mt-2 text-3xl font-bold text-sky-600">{{ $counts['arrivals_pending'] }}
                        <span class="text-base font-medium text-sky-600/70">left of {{ $counts['arrivals_total'] }}</span></p>
                </div>
                <div class="rounded-2xl bg-orange-50/70 p-5 ring-1 ring-orange-100">
                    <p class="text-xs font-medium uppercase tracking-wide text-orange-700/80">Departures</p>
                    <p class="mt-2 text-3xl font-bold text-orange-600">{{ $counts['departures_pending'] }}
                        <span class="text-base font-medium text-orange-600/70">left of {{ $counts['departures_total'] }}</span></p>
                </div>
                <div class="rounded-2xl bg-emerald-50/70 p-5 ring-1 ring-emerald-100">
                    <p class="text-xs font-medium uppercase tracking-wide text-emerald-700/80">In House</p>
                    <p class="mt-2 text-3xl font-bold text-emerald-600">{{ $counts['in_house'] }}
                        <span class="text-base font-medium text-emerald-600/70">bookings, {{ $counts['in_house_guests'] }} guests</span></p>
                </div>
                <div class="rounded-2xl {{ $inHouseBalanceCents > 0 ? 'bg-rose-50/70 ring-rose-100' : 'bg-white ring-slate-100' }} p-5 ring-1">
                    <p class="text-xs font-medium uppercase tracking-wide {{ $inHouseBalanceCents > 0 ? 'text-rose-700/80' : 'text-slate-500' }}">In-house balance due</p>
                    <p class="mt-2 text-3xl font-bold {{ $inHouseBalanceCents > 0 ? 'text-rose-600' : 'text-slate-700' }}">{{ number_format($inHouseBalanceCents / 100, 2) }}</p>
                </div>
            </div>

            {{-- Tabs and quick search --}}
            <div class="flex flex-wrap items-center justify-between gap-4">
                <div class="inline-flex rounded-xl bg-white p-1 shadow-sm ring-1 ring-slate-100">
                    @foreach ($tabs as $key => $text)
                        <a href="{{ $link(['tab' => $key]) }}"
                            class="flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-medium transition
                                {{ $tab === $key ? 'bg-indigo-500 text-white shadow-sm' : 'text-slate-600 hover:bg-indigo-50' }}">
                            {{ $text }}
                            <span class="rounded-full px-2 py-0.5 text-xs font-semibold
                                {{ $tab === $key ? 'bg-white/25 text-white' : 'bg-slate-100 text-slate-600' }}">{{ $tabCounts[$key] }}</span>
                        </a>
                    @endforeach
                </div>

                <div class="relative w-full sm:w-80">
                    <svg class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-slate-400"
                        fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-4.35-4.35M17 10.5a6.5 6.5 0 11-13 0 6.5 6.5 0 0113 0z" />
                    </svg>
                    <input id="fd-search" type="search" autocomplete="off" placeholder="Find in this list: guest, reference, room"
                        class="{{ $field }} w-full pl-9">
                </div>
            </div>

            @if ($tab === 'in_house')
                <p class="-mt-2 text-xs text-slate-400">In House shows every checked-in guest, whatever the date above is.</p>
            @endif

            {{-- List --}}
            <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-indigo-50/60">
                            <tr>
                                <th class="{{ $th }}">Guest</th>
                                <th class="{{ $th }}">Reference</th>
                                <th class="{{ $th }}">Rooms</th>
                                <th class="{{ $th }}">Stay</th>
                                <th class="{{ $th }}">Guests</th>
                                <th class="{{ $th }}">Payment</th>
                                <th class="{{ $th }}">Actions</th>
                            </tr>
                        </thead>

                        <tbody id="fd-rows" class="divide-y divide-slate-100">
                            @forelse ($reservations as $reservation)
                                @php
                                    $rooms = $reservation->items->map(fn ($item) => $item->unit?->name)->filter();
                                    $payStatus = $reservation->paymentStatus();
                                    $balanceCents = $reservation->balanceCents();
                                    $guestName = $reservation->guest?->fullName() ?? 'Guest';
                                    $inDate = $reservation->check_in->toDateString();
                                    $outDate = $reservation->check_out->toDateString();
                                    $canCheckIn = $todayString >= $inDate && $todayString < $outDate;
                                    $canNoShow = $todayString >= $inDate;
                                    $daysLeft = (int) round($today->diffInDays($reservation->check_out, false));
                                @endphp

                                <tr class="transition hover:bg-indigo-50/40"
                                    data-text="{{ strtolower($guestName . ' ' . $reservation->booking_reference . ' ' . $rooms->implode(' ') . ' ' . $reservation->guest?->phone) }}">
                                    <td class="px-5 py-4">
                                        <a href="{{ route('company.reservations.show', $reservation) }}"
                                            class="font-semibold text-slate-900 hover:text-indigo-700">{{ $guestName }}</a>
                                        <div class="text-xs text-slate-500">{{ $reservation->guest?->phone ?: $reservation->guest?->email }}</div>
                                        <span class="mt-1 inline-block rounded-full px-2 py-0.5 text-xs font-medium ring-1 {{ $statusStyles[$reservation->status] ?? 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                            {{ \App\Models\Reservation::statuses()[$reservation->status] ?? $reservation->status }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-4 text-sm">
                                        <a href="{{ route('company.reservations.show', $reservation) }}"
                                            class="font-semibold text-indigo-600 hover:text-indigo-800">{{ $reservation->booking_reference }}</a>
                                        @if (! $selected)
                                            <div class="text-xs text-slate-400">{{ $reservation->property?->name }}</div>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap gap-1">
                                            @foreach ($rooms as $room)
                                                <span class="rounded-md bg-indigo-50 px-2 py-0.5 text-xs font-semibold text-indigo-700">{{ $room }}</span>
                                            @endforeach
                                        </div>
                                    </td>

                                    <td class="px-5 py-4 text-sm text-slate-700">
                                        {{ $reservation->check_in->format('d M') }} - {{ $reservation->check_out->format('d M Y') }}
                                        <div class="text-xs text-slate-400">{{ $reservation->nights() }} night{{ $reservation->nights() > 1 ? 's' : '' }}</div>
                                        @if ($reservation->status === 'checked_in')
                                            <div class="text-xs font-semibold {{ $daysLeft < 0 ? 'text-rose-600' : ($daysLeft === 0 ? 'text-orange-600' : 'text-emerald-600') }}">
                                                @if ($daysLeft < 0)
                                                    Overstay: {{ abs($daysLeft) }} day{{ abs($daysLeft) > 1 ? 's' : '' }}
                                                @elseif ($daysLeft === 0)
                                                    Due out today
                                                @else
                                                    {{ $daysLeft }} day{{ $daysLeft > 1 ? 's' : '' }} left
                                                @endif
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4 text-sm text-slate-600">
                                        {{ $reservation->adults }}A @if ($reservation->children > 0) + {{ $reservation->children }}C @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1 {{ $payStyles[$payStatus] ?? 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                            {{ \App\Models\Reservation::paymentStatuses()[$payStatus] ?? $payStatus }}
                                        </span>
                                        @if ($balanceCents > 0)
                                            <div class="mt-1 text-xs font-semibold text-rose-600">
                                                Balance {{ $reservation->currency }} {{ number_format($balanceCents / 100, 2) }}
                                            </div>
                                        @endif
                                    </td>

                                    <td class="px-5 py-4">
                                        <div class="flex flex-wrap items-center gap-2">
                                            @if ($reservation->status === 'confirmed')
                                                @if ($canCheckIn)
                                                    <form method="POST" action="{{ route('company.reservations.check-in', $reservation) }}"
                                                        onsubmit="return confirm('Check this guest in?')">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="return_to" value="{{ $returnTo }}">
                                                        <button type="submit" class="{{ $actBtn }} bg-emerald-50 text-emerald-700 ring-1 ring-emerald-200 hover:bg-emerald-100">Check In</button>
                                                    </form>
                                                @else
                                                    <span class="{{ $actBtn }} cursor-not-allowed bg-slate-100 text-slate-400"
                                                        title="Check-in is possible from the arrival date">Check In</span>
                                                @endif

                                                @if ($canNoShow)
                                                    <form method="POST" action="{{ route('company.reservations.no-show', $reservation) }}"
                                                        onsubmit="return confirm('Mark this reservation as no-show? The rooms will be released.')">
                                                        @csrf
                                                        @method('PATCH')
                                                        <input type="hidden" name="return_to" value="{{ $returnTo }}">
                                                        <button type="submit" class="{{ $actBtn }} bg-amber-50 text-amber-700 ring-1 ring-amber-200 hover:bg-amber-100">No-show</button>
                                                    </form>
                                                @endif
                                            @elseif ($reservation->status === 'checked_in')
                                                <form method="POST" action="{{ route('company.reservations.check-out', $reservation) }}"
                                                    data-balance="{{ $balanceCents }}"
                                                    data-label="{{ $reservation->currency }} {{ number_format($balanceCents / 100, 2) }}"
                                                    onsubmit="if (Number(this.dataset.balance) > 0) { if (!confirm('This guest still owes ' + this.dataset.label + '. Check out with the balance due?')) { return false; } this.allow_balance.value = '1'; return true; } return confirm('Check this guest out?');">
                                                    @csrf
                                                    @method('PATCH')
                                                    <input type="hidden" name="allow_balance" value="0">
                                                    <input type="hidden" name="return_to" value="{{ $returnTo }}">
                                                    <button type="submit" class="{{ $actBtn }} bg-indigo-50 text-indigo-700 ring-1 ring-indigo-200 hover:bg-indigo-100">Check Out</button>
                                                </form>

                                                <a href="{{ route('company.reservations.edit', $reservation) }}"
                                                    class="{{ $actBtn }} bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50">Edit stay</a>
                                            @endif

                                            @if ($balanceCents > 0 && $reservation->status !== 'confirmed')
                                                <a href="{{ route('company.reservations.show', $reservation) }}#payments-card"
                                                    class="{{ $actBtn }} bg-rose-50 text-rose-700 ring-1 ring-rose-200 hover:bg-rose-100">Collect</a>
                                            @endif

                                            <a href="{{ route('company.reservations.show', $reservation) }}"
                                                class="{{ $actBtn }} bg-sky-50 text-sky-700 hover:bg-sky-100">View</a>
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-5 py-16 text-center">
                                        <p class="text-sm font-medium text-slate-700">
                                            @if ($tab === 'arrivals')
                                                No arrivals on {{ $date->format('d M Y') }}.
                                            @elseif ($tab === 'departures')
                                                No departures on {{ $date->format('d M Y') }}.
                                            @else
                                                No guests are in the house right now.
                                            @endif
                                        </p>
                                        <p class="text-sm text-slate-500">Use the date buttons above to look at another day.</p>
                                    </td>
                                </tr>
                            @endforelse

                            <tr id="fd-empty" class="hidden">
                                <td colspan="7" class="px-5 py-10 text-center text-sm text-slate-500">Nothing in this list matches your search.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                @if ($reservations->isNotEmpty() && $listBalanceCents > 0)
                    <div class="border-t border-slate-100 bg-rose-50/50 px-6 py-3 text-sm text-rose-700">
                        Balance still to collect in this list:
                        <strong>{{ number_format($listBalanceCents / 100, 2) }}</strong>
                    </div>
                @endif
            </div>

        </div>
    </div>

    <script>
        (function () {
            const search = document.getElementById('fd-search');
            const rows = document.querySelectorAll('#fd-rows tr[data-text]');
            const empty = document.getElementById('fd-empty');

            search.addEventListener('input', function () {
                const term = search.value.trim().toLowerCase();
                let shown = 0;

                rows.forEach(function (row) {
                    const match = term === '' || row.dataset.text.indexOf(term) !== -1;

                    row.classList.toggle('hidden', !match);

                    if (match) {
                        shown++;
                    }
                });

                empty.classList.toggle('hidden', !(rows.length > 0 && shown === 0));
            });
        })();
    </script>
</x-app-layout>
