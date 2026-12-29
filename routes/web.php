<?php

use App\Http\Controllers\Company\ReportController;
use App\Http\Controllers\Company\AvailabilityController;
use App\Http\Controllers\Company\CalendarController;
use App\Http\Controllers\Company\FrontDeskController;
use App\Http\Controllers\Company\GuestController;
use App\Http\Controllers\Company\InventoryBlockController;
use App\Http\Controllers\Company\InvoiceController;
use App\Http\Controllers\Company\PaymentController;
use App\Http\Controllers\Company\PropertyController;
use App\Http\Controllers\Company\RatePlanController;
use App\Http\Controllers\Company\RatePlanRestrictionController;
use App\Http\Controllers\Company\RatePlanSeasonController;
use App\Http\Controllers\Company\ReservationController;
use App\Http\Controllers\Company\RoomTypeController;
use App\Http\Controllers\Company\StaffController;
use App\Http\Controllers\Company\TaxRuleController;
use App\Http\Controllers\Company\UnitController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SuperAdmin\CompanyAdminController;
use App\Http\Controllers\SuperAdmin\CompanyController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::middleware(['auth', 'verified', 'active.company'])->group(function () {

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

Route::middleware(['auth', 'verified', 'can:isSuperAdmin'])
    ->prefix('superadmin')
    ->name('superadmin.')
    ->group(function () {
        Route::resource('companies', CompanyController::class)->except(['show']);
        Route::resource('company-admins', CompanyAdminController::class)
            ->only(['index', 'create', 'store']);
    });

/*
|--------------------------------------------------------------------------
| Company pages
|--------------------------------------------------------------------------
| Everyone who works for a company can come in, and every group below needs
| the permission of its role (see app/Support/Permissions.php).
*/
Route::middleware(['auth', 'verified', 'active.company', 'can:isCompanyStaff'])
    ->prefix('company')
    ->name('company.')
    ->group(function () {

        // Staff accounts
        Route::middleware('can:staff.manage')->group(function () {
            Route::get('staff', [StaffController::class, 'index'])->name('staff.index');
            Route::get('staff/create', [StaffController::class, 'create'])->name('staff.create');
            Route::post('staff', [StaffController::class, 'store'])->name('staff.store');
            Route::get('staff/{staff}/edit', [StaffController::class, 'edit'])->name('staff.edit');
            Route::put('staff/{staff}', [StaffController::class, 'update'])->name('staff.update');
            Route::patch('staff/{staff}/status', [StaffController::class, 'toggleStatus'])->name('staff.status');
        });

        // Front desk
        Route::middleware('can:front-desk.view')->group(function () {
            Route::get('front-desk', [FrontDeskController::class, 'index'])
                ->name('front-desk.index');
        });

        // Setup: properties, room types, rooms and blocks
        Route::middleware('can:properties.manage')->group(function () {
            Route::resource('properties', PropertyController::class)
                ->except(['show', 'destroy']);

            Route::patch('properties/{property}/status', [PropertyController::class, 'toggleStatus'])
                ->name('properties.status');

            Route::get('properties/{property}/room-types', [RoomTypeController::class, 'index'])
                ->name('room-types.index');
            Route::get('properties/{property}/room-types/create', [RoomTypeController::class, 'create'])
                ->name('room-types.create');
            Route::post('properties/{property}/room-types', [RoomTypeController::class, 'store'])
                ->name('room-types.store');

            Route::get('room-types/{roomType}/edit', [RoomTypeController::class, 'edit'])
                ->name('room-types.edit');
            Route::put('room-types/{roomType}', [RoomTypeController::class, 'update'])
                ->name('room-types.update');
            Route::patch('room-types/{roomType}/status', [RoomTypeController::class, 'toggleStatus'])
                ->name('room-types.status');

            Route::get('properties/{property}/units', [UnitController::class, 'index'])
                ->name('units.index');
            Route::get('properties/{property}/units/create', [UnitController::class, 'create'])
                ->name('units.create');
            Route::post('properties/{property}/units', [UnitController::class, 'store'])
                ->name('units.store');

            Route::get('units/{unit}/edit', [UnitController::class, 'edit'])
                ->name('units.edit');
            Route::put('units/{unit}', [UnitController::class, 'update'])
                ->name('units.update');
            Route::patch('units/{unit}/status', [UnitController::class, 'updateStatus'])
                ->name('units.status');

            Route::get('properties/{property}/blocks', [InventoryBlockController::class, 'index'])
                ->name('blocks.index');
            Route::get('properties/{property}/blocks/create', [InventoryBlockController::class, 'create'])
                ->name('blocks.create');
            Route::post('properties/{property}/blocks', [InventoryBlockController::class, 'store'])
                ->name('blocks.store');

            Route::delete('blocks/{block}', [InventoryBlockController::class, 'destroy'])
                ->name('blocks.destroy');
        });

        // Rates: rate plans, seasons, restrictions and taxes
        Route::middleware('can:rates.manage')->group(function () {
            // "create" must stay above "{ratePlan}"
            Route::get('rate-plans', [RatePlanController::class, 'index'])
                ->name('rate-plans.index');
            Route::get('rate-plans/create', [RatePlanController::class, 'create'])
                ->name('rate-plans.create');
            Route::post('rate-plans', [RatePlanController::class, 'store'])
                ->name('rate-plans.store');
            Route::get('rate-plans/{ratePlan}/edit', [RatePlanController::class, 'edit'])
                ->name('rate-plans.edit');
            Route::put('rate-plans/{ratePlan}', [RatePlanController::class, 'update'])
                ->name('rate-plans.update');
            Route::put('rate-plans/{ratePlan}/prices', [RatePlanController::class, 'updatePrices'])
                ->name('rate-plans.prices');
            Route::patch('rate-plans/{ratePlan}/status', [RatePlanController::class, 'toggleStatus'])
                ->name('rate-plans.status');

            Route::get('rate-plans/{ratePlan}/seasons/create', [RatePlanSeasonController::class, 'create'])
                ->name('rate-plan-seasons.create');
            Route::post('rate-plans/{ratePlan}/seasons', [RatePlanSeasonController::class, 'store'])
                ->name('rate-plan-seasons.store');
            Route::get('seasons/{season}/edit', [RatePlanSeasonController::class, 'edit'])
                ->name('rate-plan-seasons.edit');
            Route::put('seasons/{season}', [RatePlanSeasonController::class, 'update'])
                ->name('rate-plan-seasons.update');
            Route::delete('seasons/{season}', [RatePlanSeasonController::class, 'destroy'])
                ->name('rate-plan-seasons.destroy');

            Route::get('rate-plans/{ratePlan}/restrictions/create', [RatePlanRestrictionController::class, 'create'])
                ->name('rate-plan-restrictions.create');
            Route::post('rate-plans/{ratePlan}/restrictions', [RatePlanRestrictionController::class, 'store'])
                ->name('rate-plan-restrictions.store');
            Route::get('restrictions/{restriction}/edit', [RatePlanRestrictionController::class, 'edit'])
                ->name('rate-plan-restrictions.edit');
            Route::put('restrictions/{restriction}', [RatePlanRestrictionController::class, 'update'])
                ->name('rate-plan-restrictions.update');
            Route::delete('restrictions/{restriction}', [RatePlanRestrictionController::class, 'destroy'])
                ->name('rate-plan-restrictions.destroy');

            Route::get('taxes', [TaxRuleController::class, 'index'])
                ->name('taxes.index');
            Route::get('taxes/create', [TaxRuleController::class, 'create'])
                ->name('taxes.create');
            Route::post('taxes', [TaxRuleController::class, 'store'])
                ->name('taxes.store');
            Route::get('taxes/{taxRule}/edit', [TaxRuleController::class, 'edit'])
                ->name('taxes.edit');
            Route::put('taxes/{taxRule}', [TaxRuleController::class, 'update'])
                ->name('taxes.update');
            Route::patch('taxes/{taxRule}/status', [TaxRuleController::class, 'toggleStatus'])
                ->name('taxes.status');
        });

        // Guests: the "manage" group comes first so that "create" is not taken as a guest id
        Route::middleware('can:guests.manage')->group(function () {
            Route::resource('guests', GuestController::class)
                ->only(['create', 'store', 'edit', 'update']);
        });

        Route::middleware('can:guests.view')->group(function () {
            Route::resource('guests', GuestController::class)
                ->only(['index', 'show']);
        });

        // Availability search and booking calendar
        Route::middleware('can:availability.view')->group(function () {
            Route::get('availability', [AvailabilityController::class, 'index'])
                ->name('availability.index');

            Route::get('calendar', [CalendarController::class, 'index'])
                ->name('calendar.index');
        });

        // Reservations: the "manage" group comes first so that "create" is not taken as a reservation id
        Route::middleware('can:reservations.manage')->group(function () {
            Route::get('reservations/create', [ReservationController::class, 'create'])
                ->name('reservations.create');
            Route::post('reservations', [ReservationController::class, 'store'])
                ->name('reservations.store');
            Route::get('reservations/{reservation}/edit', [ReservationController::class, 'edit'])
                ->name('reservations.edit');
            Route::put('reservations/{reservation}', [ReservationController::class, 'update'])
                ->name('reservations.update');
            Route::patch('reservations/{reservation}/check-in', [ReservationController::class, 'checkIn'])
                ->name('reservations.check-in');
            Route::patch('reservations/{reservation}/check-out', [ReservationController::class, 'checkOut'])
                ->name('reservations.check-out');
            Route::patch('reservations/{reservation}/no-show', [ReservationController::class, 'noShow'])
                ->name('reservations.no-show');
            Route::patch('reservations/{reservation}/cancel', [ReservationController::class, 'cancel'])
                ->name('reservations.cancel');
        });

        Route::middleware('can:reservations.view')->group(function () {
            Route::get('reservations', [ReservationController::class, 'index'])
                ->name('reservations.index');
            Route::get('reservations/{reservation}', [ReservationController::class, 'show'])
                ->name('reservations.show');
        });

        // Payments, invoices and receipts
        Route::middleware('can:payments.view')->group(function () {
            Route::get('payments', [PaymentController::class, 'index'])
                ->name('payments.index');
            Route::get('payments/{payment}/receipt', [PaymentController::class, 'receipt'])
                ->name('payments.receipt');
            Route::get('reservations/{reservation}/invoice', [InvoiceController::class, 'show'])
                ->name('reservations.invoice');
        });

        Route::middleware('can:payments.record')->group(function () {
            Route::post('reservations/{reservation}/payments', [PaymentController::class, 'store'])
                ->name('payments.store');
        });

        Route::middleware('can:payments.refund')->group(function () {
            Route::post('reservations/{reservation}/refunds', [PaymentController::class, 'refund'])
                ->name('payments.refund');
            Route::patch('payments/{payment}/void', [PaymentController::class, 'void'])
                ->name('payments.void');
        });

                // Reports and CSV exports
        Route::middleware('can:reports.view')->group(function () {
            Route::get('reports', [ReportController::class, 'index'])
                ->name('reports.index');
            Route::get('reports/occupancy', [ReportController::class, 'occupancy'])
                ->name('reports.occupancy');
            Route::get('reports/revenue', [ReportController::class, 'revenue'])
                ->name('reports.revenue');
            Route::get('reports/payments', [ReportController::class, 'payments'])
                ->name('reports.payments');
            Route::get('reports/bookings', [ReportController::class, 'bookings'])
                ->name('reports.bookings');
        });
    });

require __DIR__ . '/auth.php';