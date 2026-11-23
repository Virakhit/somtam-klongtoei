<?php

use App\Enums\BackOfficeRole;
use App\Http\Controllers\BackOffice\InitialPasswordController;
use App\Http\Controllers\BackOfficeDashboardController;
use App\Http\Controllers\BackOfficeSessionController;
use App\Http\Middleware\RequireBackOfficePasswordChange;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('/', 'back-office.login');
    Route::view('/login', 'back-office.login')->name('login');
    Route::post('/login', [BackOfficeSessionController::class, 'store'])->name('login.store');
    Route::view('/employee/login', 'back-office.login', ['employee' => true])->name('employee.login');
    Route::post('/employee/login', [BackOfficeSessionController::class, 'storeEmployee'])->name('employee.login.store');
});

Route::middleware(['auth', 'auth.session', 'can:access-back-office'])->group(function () {
    Route::get('/back-office/change-password', [InitialPasswordController::class, 'edit'])
        ->name('back-office.password.change');
    Route::put('/back-office/change-password', [InitialPasswordController::class, 'update'])
        ->name('back-office.password.update');
    Route::post('/logout', [BackOfficeSessionController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'auth.session', RequireBackOfficePasswordChange::class, 'can:access-back-office'])->group(function () {
    Route::get('/back-office', [BackOfficeSessionController::class, 'dashboard'])->name('dashboard');

    Route::get('/back-office/shop', [BackOfficeDashboardController::class, 'shop'])
        ->middleware('can:access-shop')->name('back-office.shop');

    Route::get('/back-office/admin', [BackOfficeDashboardController::class, 'admin'])
        ->middleware('can:access-admin')->name('back-office.admin');

    Route::view('/back-office/employee', 'back-office.dashboard', ['role' => BackOfficeRole::Employee])
        ->middleware('can:access-employee')->name('back-office.employee');

    Route::prefix('back-office')->name('back-office.')->group(function () {
        foreach (glob(__DIR__.'/back-office/*.php') as $module) {
            require $module;
        }
    });
});

foreach (glob(__DIR__.'/ordering/*.php') as $module) {
    require $module;
}

require __DIR__.'/customer-account.php';
