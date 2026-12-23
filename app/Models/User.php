<?php

namespace App\Models;

use App\Support\Permissions;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable([
    'name',
    'email',
    'password',
    'role',
    'company_id',
    'status',
])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the company this user belongs to.
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * Check if the user is a Super Admin.
     */
    public function isSuperAdmin(): bool
    {
        return $this->role === 'super_admin';
    }

    /**
     * Check if the user has the Company Admin role (the owner of a company account).
     */
    public function isCompanyAdmin(): bool
    {
        return $this->role === 'company_admin';
    }

    /**
     * Check if the user works for a company, in any role
     * (Company Admin, Manager, Receptionist or Finance).
     */
    public function isCompanyStaff(): bool
    {
        return array_key_exists((string) $this->role, Permissions::companyRoles());
    }

    /**
     * Does this user's role allow the permission? An inactive account allows nothing.
     */
    public function hasPermission(string $permission): bool
    {
        if (! $this->isCompanyStaff() || $this->company_id === null || ($this->status ?? 'active') === 'inactive') {
            return false;
        }

        return in_array($permission, Permissions::forRole($this->role), true);
    }

    /**
     * Role name for the screens, for example "Receptionist".
     */
    public function roleLabel(): string
    {
        if ($this->isSuperAdmin()) {
            return 'Super Admin';
        }

        return Permissions::companyRoles()[$this->role] ?? ucfirst(str_replace('_', ' ', (string) $this->role));
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
