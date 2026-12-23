@php
    $th = 'px-5 py-3 text-left text-xs font-semibold uppercase tracking-wide text-indigo-900/60';
    $softBtn = 'rounded-lg px-3 py-1.5 text-sm font-medium transition';
    $roleStyles = [
        'company_admin' => 'bg-violet-50 text-violet-700 ring-violet-200',
        'manager' => 'bg-sky-50 text-sky-700 ring-sky-200',
        'receptionist' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'finance' => 'bg-amber-50 text-amber-700 ring-amber-200',
    ];
    $assignable = \App\Support\Permissions::assignableRoles();
@endphp

<x-app-layout>
    <x-slot name="header">
        <h2 class="text-xl font-semibold text-gray-800">Staff</h2>
    </x-slot>

    <div class="min-h-[75vh] bg-gradient-to-b from-indigo-50 via-slate-50 to-white py-10">
        <div class="w-full space-y-6 px-6 lg:px-8">

            {{-- Page heading --}}
            <div class="flex flex-wrap items-center justify-between gap-4 rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <div class="flex items-center gap-4">
                    <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-indigo-50 text-indigo-600">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-5-3.87M9 20H4v-2a4 4 0 015-3.87m6-5.13a4 4 0 11-8 0 4 4 0 018 0zm6 2a3 3 0 11-6 0 3 3 0 016 0zM3 12a3 3 0 116 0 3 3 0 01-6 0z" />
                        </svg>
                    </span>
                    <div>
                        <h3 class="text-lg font-semibold text-slate-900">Staff Accounts</h3>
                        <p class="text-sm text-slate-500">People who work for {{ auth()->user()->company->name }} and what they can open.</p>
                    </div>
                </div>

                <a href="{{ route('company.staff.create') }}"
                    class="rounded-xl bg-gradient-to-r from-indigo-500 to-violet-500 px-4 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:from-indigo-600 hover:to-violet-600">
                    + Add Staff
                </a>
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

            {{-- Staff list --}}
            <div class="overflow-hidden rounded-2xl bg-white shadow-sm ring-1 ring-slate-100">
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-100">
                        <thead class="bg-indigo-50/60">
                            <tr>
                                <th class="{{ $th }}">Name</th>
                                <th class="{{ $th }}">Email</th>
                                <th class="{{ $th }}">Role</th>
                                <th class="{{ $th }}">Status</th>
                                <th class="{{ $th }}">Actions</th>
                            </tr>
                        </thead>

                        <tbody class="divide-y divide-slate-100">
                            @forelse ($staff as $member)
                                @php
                                    $isActive = ($member->status ?? 'active') === 'active';
                                    $editable = in_array($member->role, $assignable, true);
                                @endphp

                                <tr class="transition hover:bg-indigo-50/40 {{ $isActive ? '' : 'opacity-70' }}">
                                    <td class="px-5 py-4 font-semibold text-slate-900">
                                        {{ $member->name }}
                                        @if ($member->id === auth()->id())
                                            <span class="ml-1 text-xs font-normal text-slate-400">(you)</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4 text-sm text-slate-600">{{ $member->email }}</td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1 {{ $roleStyles[$member->role] ?? 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                            {{ $member->roleLabel() }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        <span class="rounded-full px-2.5 py-1 text-xs font-medium ring-1
                                            {{ $isActive ? 'bg-emerald-50 text-emerald-700 ring-emerald-200' : 'bg-slate-100 text-slate-600 ring-slate-200' }}">
                                            {{ $isActive ? 'Active' : 'Inactive' }}
                                        </span>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($editable)
                                            <div class="flex items-center gap-2">
                                                <a href="{{ route('company.staff.edit', $member) }}"
                                                    class="{{ $softBtn }} bg-indigo-50 text-indigo-700 hover:bg-indigo-100">Edit</a>

                                                <form method="POST" action="{{ route('company.staff.status', $member) }}"
                                                    onsubmit="return confirm('{{ $isActive ? 'Deactivate' : 'Activate' }} this account?')">
                                                    @csrf
                                                    @method('PATCH')
                                                    <button type="submit"
                                                        class="{{ $softBtn }} {{ $isActive ? 'bg-rose-50 text-rose-600 hover:bg-rose-100' : 'bg-emerald-50 text-emerald-700 hover:bg-emerald-100' }}">
                                                        {{ $isActive ? 'Deactivate' : 'Activate' }}
                                                    </button>
                                                </form>
                                            </div>
                                        @else
                                            <span class="text-xs text-slate-400">Managed by the platform administrator</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="px-5 py-16 text-center text-sm text-slate-500">No staff yet.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- What each role can do --}}
            <div class="rounded-2xl bg-white p-6 shadow-sm ring-1 ring-slate-100">
                <h4 class="text-sm font-semibold text-indigo-700">What each role can do</h4>

                <dl class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                    @foreach (\App\Support\Permissions::companyRoles() as $role => $roleName)
                        <div class="rounded-xl bg-slate-50 px-5 py-4">
                            <dt class="text-sm font-semibold text-slate-800">{{ $roleName }}</dt>
                            <dd class="mt-1 text-sm text-slate-600">{{ \App\Support\Permissions::description($role) }}</dd>
                        </div>
                    @endforeach
                </dl>
            </div>

        </div>
    </div>
</x-app-layout>
