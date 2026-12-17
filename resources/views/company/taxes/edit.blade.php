<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Edit Tax Rule - {{ $taxRule->name }}</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="mx-auto max-w-3xl px-6">

            <a href="{{ route('company.taxes.index') }}"
                class="text-sm font-medium text-indigo-600 hover:text-indigo-800">&larr; Back to Taxes</a>

            <div class="mt-3 rounded-2xl bg-white p-8 shadow-sm ring-1 ring-slate-100">
                <p class="mb-5 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-100">
                    Bookings that are already saved keep the tax they were booked with. A change here applies to new bookings and to edited bookings.
                </p>

                <form method="POST" action="{{ route('company.taxes.update', $taxRule) }}">
                    @csrf
                    @method('PUT')

                    @include('company.taxes._form')

                    <div class="mt-8 flex items-center justify-between border-t border-slate-100 pt-6">
                        <a href="{{ route('company.taxes.index') }}"
                            class="text-sm font-medium text-slate-500 hover:text-slate-800">Cancel</a>

                        <button type="submit"
                            class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-6 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
                            Update Tax Rule
                        </button>
                    </div>
                </form>
            </div>

        </div>
    </div>
</x-app-layout>
