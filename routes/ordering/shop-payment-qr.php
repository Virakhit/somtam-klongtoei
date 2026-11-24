<?php

use App\Http\Controllers\ShopPaymentQrController;
use App\Services\Payments\ShopPaymentQr;
use Illuminate\Support\Facades\Route;

Route::get('/payment-assets/qr/{image}', ShopPaymentQrController::class)
    ->where('image', ShopPaymentQr::IMAGE_PATTERN)
    ->name('shop-payment-qr.show');
