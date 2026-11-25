<?php

use App\Http\Controllers\BackOffice\PickupController;
use App\Models\Order;
use Illuminate\Support\Facades\Route;

Route::prefix('pickups')->name('pickups.')->can('viewAny', Order::class)->group(function () {
    Route::get('/', [PickupController::class, 'index'])->name('index');
    Route::get('/{order}', [PickupController::class, 'show'])->whereNumber('order')->name('show');
    Route::post('/{order}/confirm', [PickupController::class, 'confirm'])->whereNumber('order')->name('confirm');
});
