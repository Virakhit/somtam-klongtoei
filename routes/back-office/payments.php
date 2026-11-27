<?php

use App\Http\Controllers\BackOffice\OrderItemCancellationController;
use App\Http\Controllers\BackOffice\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('payments/{tableSession}/confirm', [PaymentController::class, 'confirm'])
        ->whereNumber('tableSession')->name('payments.confirm');
    Route::post('payments/{tableSession}/close-without-payment', [PaymentController::class, 'closeWithoutPayment'])
        ->whereNumber('tableSession')->name('payments.close-without-payment');
    Route::prefix('payments/{tableSession}/items/{item}/cancellation')
        ->whereNumber(['tableSession', 'item'])->controller(OrderItemCancellationController::class)->group(function () {
            Route::post('/review', 'preview')->name('payments.cancellations.preview');
            Route::post('/', 'store')->name('payments.cancellations.store');
        });
});
