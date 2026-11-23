<?php

use App\Http\Controllers\Ordering\CustomerPaymentController;
use Illuminate\Support\Facades\Route;

Route::prefix('order/{token}/payment')->group(function () {
    Route::get('/', [CustomerPaymentController::class, 'show'])->name('ordering.payments.show');
    Route::post('/promotion', [CustomerPaymentController::class, 'selectPromotion'])->name('ordering.payments.promotion');
});
