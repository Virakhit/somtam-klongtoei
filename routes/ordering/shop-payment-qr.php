<?php

use App\Http\Controllers\ShopPaymentQrController;
use App\Http\Middleware\RequireBackOfficePasswordChange;
use App\Services\Payments\ShopPaymentQr;
use Illuminate\Support\Facades\Route;

Route::get('/payment-assets/qr/{image}', ShopPaymentQrController::class)
    ->middleware(['auth', 'auth.session', RequireBackOfficePasswordChange::class, 'can:access-back-office'])
    ->where('image', ShopPaymentQr::IMAGE_PATTERN)
    ->name('shop-payment-qr.show');
