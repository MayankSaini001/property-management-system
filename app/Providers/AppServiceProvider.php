<?php

namespace App\Providers;

use App\Support\Permissions;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::define('isSuperAdmin', function ($user) {
            return $user->isSuperAdmin();
        });

        Gate::define('isCompanyAdmin', function ($user) {
            return $user->isCompanyAdmin();
        });

        // Any user who works for a company, in any role.
        Gate::define('isCompanyStaff', function ($user) {
            return $user->isCompanyStaff();
        });

        // One gate for every permission, for example can:reservations.manage in the routes
        // and @can('payments.refund') in the views.
        foreach (array_keys(Permissions::all()) as $permission) {
            Gate::define($permission, function ($user) use ($permission) {
                return $user->hasPermission($permission);
            });
        }
    }
}
