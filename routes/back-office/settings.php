<?php

use App\Http\Controllers\BackOffice\ShopSettingsController;
use Illuminate\Support\Facades\Route;

Route::middleware('can:manage-shop-settings')->prefix('settings')->name('settings.')->group(function () {
    Route::get('/', [ShopSettingsController::class, 'index'])->name('index');
    Route::put('/', [ShopSettingsController::class, 'update'])->name('update');
});
