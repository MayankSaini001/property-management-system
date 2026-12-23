{{-- Shared fields for Add / Edit Staff. Needs $staffMember. --}}
@php
    $input = 'w-full rounded-xl border-slate-200 bg-slate-50 text-sm text-slate-700 shadow-none focus:border-indigo-400 focus:bg-white focus:ring-2 focus:ring-indigo-100';
    $label = 'mb-1.5 block text-xs font-semibold uppercase tracking-wide text-slate-500';
    $error = 'mt-1 text-sm text-rose-600';
    $editing = $staffMember->exists;
@endphp

<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">

    <div>
        <label for="name" class="{{ $label }}">Full Name *</label>
        <input id="name" name="name" type="text" required maxlength="255" value="{{ old('name', $staffMember->name) }}" class="{{ $input }}">
        @error('name') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="email" class="{{ $label }}">Email (login) *</label>
        <input id="email" name="email" type="email" required maxlength="255" value="{{ old('email', $staffMember->email) }}" class="{{ $input }}">
        @error('email') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="role" class="{{ $label }}">Role *</label>
        <select id="role" name="role" required class="{{ $input }}">
            @foreach (\App\Support\Permissions::assignableRoles() as $role)
                <option value="{{ $role }}" @selected(old('role', $staffMember->role) === $role)>
                    {{ \App\Support\Permissions::companyRoles()[$role] }}
                </option>
            @endforeach
        </select>
        @error('role') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="status" class="{{ $label }}">Status *</label>
        <select id="status" name="status" required class="{{ $input }}">
            <option value="active" @selected(old('status', $staffMember->status ?? 'active') === 'active')>Active</option>
            <option value="inactive" @selected(old('status', $staffMember->status) === 'inactive')>Inactive</option>
        </select>
        @error('status') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password" class="{{ $label }}">{{ $editing ? 'New Password' : 'Password *' }}</label>
        <input id="password" name="password" type="password" autocomplete="new-password"
            @unless ($editing) required @endunless class="{{ $input }}" placeholder="{{ $editing ? 'Leave empty to keep the old one' : 'At least 8 characters' }}">
        @error('password') <p class="{{ $error }}">{{ $message }}</p> @enderror
    </div>

    <div>
        <label for="password_confirmation" class="{{ $label }}">Confirm Password</label>
        <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" class="{{ $input }}">
    </div>

    <div class="rounded-xl bg-indigo-50 px-5 py-4 text-sm text-indigo-900 ring-1 ring-indigo-100 sm:col-span-2">
        <p class="font-semibold">What each role can do</p>
        <ul class="mt-2 space-y-1.5 text-indigo-800">
            @foreach (\App\Support\Permissions::assignableRoles() as $role)
                <li>
                    <strong>{{ \App\Support\Permissions::companyRoles()[$role] }}:</strong>
                    {{ \App\Support\Permissions::description($role) }}
                </li>
            @endforeach
        </ul>
    </div>

</div>
