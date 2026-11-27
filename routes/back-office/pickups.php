<?php

use App\Http\Controllers\BackOffice\PickupController;
use App\Models\Order;
use Illuminate\Support\Facades\Route;

Route::prefix('pickups')->name('pickups.')->can('viewAny', Order::class)->group(function () {
    Route::get('/', [PickupController::class, 'index'])->name('index');
    Route::get('/{order}', [PickupController::class, 'show'])->whereNumber('order')->name('show');
    Route::post('/{order}/items/{item}/cancellation/review', [PickupController::class, 'previewCancellation'])
        ->whereNumber(['order', 'item'])->name('cancellations.preview');
    Route::post('/{order}/items/{item}/cancellation', [PickupController::class, 'storeCancellation'])
        ->whereNumber(['order', 'item'])->name('cancellations.store');
    Route::post('/{order}/confirm', [PickupController::class, 'confirm'])->whereNumber('order')->name('confirm');
});
