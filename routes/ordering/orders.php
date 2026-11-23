<?php

use App\Http\Controllers\QrOrderController;
use App\Http\Middleware\QrOrderHeaders;
use Illuminate\Support\Facades\Route;

Route::controller(QrOrderController::class)->middleware(QrOrderHeaders::class)->group(function () {
    Route::get('/order/{token}/menu', 'create')->name('ordering.orders.create');
    Route::get('/order/{token}/orders', 'index')->middleware('throttle:180,1,self-order-history')->name('ordering.orders.index');
    Route::post('/order/{token}/orders', 'store')->middleware('throttle:30,1')->name('ordering.orders.store');
});
