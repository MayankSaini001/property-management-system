<?php

namespace App\Http\Controllers\Company;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Permissions;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class StaffController extends Controller
{
    /**
     * List the people who work for the company. The route already needs the staff.manage permission.
     */
    public function index(Request $request): View
    {
        $staff = User::where('company_id', $request->user()->company_id)
            ->whereIn('role', array_keys(Permissions::companyRoles()))
            ->orderBy('role')
            ->orderBy('name')
            ->get();

        return view('company.staff.index', compact('staff'));
    }

    /**
     * Show the Add Staff form.
     */
    public function create(): View
    {
        $staffMember = new User(['role' => 'receptionist', 'status' => 'active']);

        return view('company.staff.create', compact('staffMember'));
    }

    /**
     * Save a new staff account. The company always comes from the logged-in admin.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')],
            'role' => ['required', Rule::in(Permissions::assignableRoles())],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $staffMember = new User([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => $validated['role'],
            'status' => $validated['status'],
            'company_id' => $request->user()->company_id,
        ]);

        // The account is created by the admin, so the email does not need a separate verification.
        $staffMember->email_verified_at = now();
        $staffMember->save();

        return redirect()
            ->route('company.staff.index')
            ->with('success', $staffMember->name . ' was added as ' . $staffMember->roleLabel() . '.');
    }

    /**
     * Show the Edit Staff form.
     */
    public function edit(Request $request, User $staff): View
    {
        $this->authorizeStaff($request, $staff);

        return view('company.staff.edit', ['staffMember' => $staff]);
    }

    /**
     * Update a staff account. The password changes only when a new one is typed.
     */
    public function update(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeStaff($request, $staff);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique('users', 'email')->ignore($staff->id)],
            'role' => ['required', Rule::in(Permissions::assignableRoles())],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'password' => ['nullable', 'confirmed', Password::defaults()],
        ]);

        $staff->name = $validated['name'];
        $staff->email = $validated['email'];
        $staff->role = $validated['role'];
        $staff->status = $validated['status'];

        if (! empty($validated['password'])) {
            $staff->password = $validated['password'];
        }

        $staff->save();

        return redirect()
            ->route('company.staff.index')
            ->with('success', 'Staff account updated successfully.');
    }

    /**
     * Switch a staff account on or off. An account that is switched off is logged out on its next click.
     */
    public function toggleStatus(Request $request, User $staff): RedirectResponse
    {
        $this->authorizeStaff($request, $staff);

        $staff->status = ($staff->status ?? 'active') === 'active' ? 'inactive' : 'active';
        $staff->save();

        return back()->with(
            'success',
            $staff->name . ($staff->status === 'active' ? ' is active again.' : ' was deactivated.')
        );
    }

    /**
     * Only staff of the same company, and never a Company Admin account, can be changed here.
     */
    private function authorizeStaff(Request $request, User $staff): void
    {
        abort_unless(
            (int) $staff->company_id === (int) $request->user()->company_id
                && in_array($staff->role, Permissions::assignableRoles(), true),
            403
        );
    }
}
