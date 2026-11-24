<?php

use App\Http\Controllers\BackOffice\ShopPaymentSettingsController;
use App\Http\Controllers\BackOffice\ShopSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:manage-shop-settings')->prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [ShopSettingsController::class, 'index'])->name('index');
    Route::put('/', [ShopSettingsController::class, 'update'])->name('update');

    Route::prefix('payments')->name('payments.')->controller(ShopPaymentSettingsController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::put('/qr', 'updateQr')->name('qr.update');
        Route::delete('/qr', 'destroyQr')->name('qr.destroy');
        Route::put('/bank', 'updateBank')->name('bank.update');
    });
});
