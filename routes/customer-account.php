<?php

use App\Http\Controllers\Customer\AccountController;
use App\Http\Controllers\Customer\OrderClaimController;
use App\Http\Controllers\Customer\OrderReviewController;
use App\Http\Controllers\Customer\SessionController;
use App\Http\Middleware\QrOrderHeaders;
use Illuminate\Support\Facades\Route;

Route::prefix('account')->name('customer.')->group(function (): void {
    Route::delete('claim', [OrderClaimController::class, 'cancel'])->middleware(['auth.session', QrOrderHeaders::class])->name('claim.cancel');

    Route::middleware(['guest', QrOrderHeaders::class])->group(function (): void {
        Route::view('register', 'customer.register')->name('register');
        Route::post('register', [AccountController::class, 'store'])->middleware('throttle:6,1,customer-register')->name('register.store');
        Route::view('login', 'customer.login')->name('login');
        Route::post('login', [SessionController::class, 'store'])->name('login.store');
    });

    Route::middleware(['auth', 'auth.session', 'can:access-customer-account', QrOrderHeaders::class])->group(function (): void {
        Route::get('orders', [OrderReviewController::class, 'index'])->name('orders.index');
        Route::post('orders/{order}/items/{item}/review', [OrderReviewController::class, 'store'])
            ->whereNumber(['order', 'item'])->name('reviews.store');
        Route::get('claims/{order}', [OrderClaimController::class, 'show'])->whereNumber('order')->name('claim.show');
        Route::post('claims/{order}', [OrderClaimController::class, 'confirm'])->whereNumber('order')->name('claim.confirm');
        Route::get('/', [AccountController::class, 'edit'])->name('profile');
        Route::patch('/', [AccountController::class, 'update'])->name('profile.update');
        Route::post('logout', [SessionController::class, 'destroy'])->name('logout');
    });
});
