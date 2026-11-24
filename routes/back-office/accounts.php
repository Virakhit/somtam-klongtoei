<?php

use App\Http\Controllers\BackOffice\AccountController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->prefix('accounts')->name('accounts.')->controller(AccountController::class)->group(function (): void {
    Route::get('/', 'index')->can('viewBackOfficeAccounts', User::class)->name('index');
    Route::get('/create', 'create')->can('createEmployeeAccount', User::class)->name('create');
    Route::post('/', 'store')->can('createEmployeeAccount', User::class)->name('store');
    Route::get('/{account}/edit', 'edit')->whereNumber('account')->can('manageBackOfficeAccount', 'account')->name('edit');
    Route::patch('/{account}', 'update')->whereNumber('account')->can('manageBackOfficeAccount', 'account')->name('update');
    Route::patch('/{account}/suspend', 'suspend')->whereNumber('account')->can('manageBackOfficeAccount', 'account')->name('suspend');
    Route::patch('/{account}/activate', 'activate')->whereNumber('account')->can('activateEmployeeAccount', 'account')->name('activate');
});
