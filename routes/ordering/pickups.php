<?php

use App\Http\Controllers\Ordering\PickupController;
use App\Http\Middleware\QrOrderHeaders;
use Illuminate\Support\Facades\Route;

Route::prefix('takeaway')->name('takeaway.')->middleware(QrOrderHeaders::class)->group(function () {
    Route::get('/', [PickupController::class, 'index'])->name('index')->block();
    Route::post('/orders', [PickupController::class, 'store'])->middleware('throttle:20,1,pickup-submit')->name('store')->block();
    Route::get('/orders/{order}', [PickupController::class, 'show'])->whereNumber('order')
        ->middleware('throttle:pickup-status')->name('show')->block();
});
