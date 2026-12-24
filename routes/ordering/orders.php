<?php

use App\Http\Controllers\Customer\OrderClaimController;
use App\Http\Controllers\Ordering\ClosedRoundController;
use App\Http\Controllers\QrOrderController;
use App\Http\Middleware\QrOrderHeaders;
use Illuminate\Support\Facades\Route;

Route::controller(QrOrderController::class)->middleware(QrOrderHeaders::class)->group(function () {
    Route::get('/order/{token}/menu', 'create')->name('ordering.orders.create');
    Route::get('/order/{token}/membership/{action}', 'membership')
        ->whereIn('action', ['register', 'login'])->middleware('guest')->name('ordering.orders.membership');
    Route::get('/order/{token}/orders', 'index')->middleware('throttle:self-order-history')->name('ordering.orders.index');
    Route::post('/order/{token}/orders', 'store')->middleware('throttle:self-order-submit')->name('ordering.orders.store');
});

Route::post('/order/{token}/orders/{order}/claim', [OrderClaimController::class, 'select'])
    ->whereNumber('order')->middleware(QrOrderHeaders::class)->name('ordering.orders.claim');

Route::middleware(QrOrderHeaders::class)->controller(ClosedRoundController::class)->group(function () {
    Route::get('/order/{token}/thanks', 'show')->name('ordering.orders.thanks');
    Route::get('/order/{token}/review-login', 'login')->name('ordering.orders.review-login');
});
