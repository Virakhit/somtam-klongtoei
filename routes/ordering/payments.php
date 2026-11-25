<?php

use App\Http\Controllers\Ordering\OrderPromotionController;
use Illuminate\Support\Facades\Route;

Route::controller(OrderPromotionController::class)->prefix('order/{token}')->group(function () {
    Route::get('/payment', 'redirectLegacyPayment')->name('ordering.payments.show');
    Route::post('/payment/promotion', 'selectPromotion')->name('ordering.payments.promotion');
    Route::post('/orders/promotion', 'selectPromotion')->name('ordering.orders.promotion');
});
