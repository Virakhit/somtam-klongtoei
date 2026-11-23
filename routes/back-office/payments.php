<?php

use App\Http\Controllers\BackOffice\PaymentController;
use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::get('payments', [PaymentController::class, 'index'])->name('payments.index');
    Route::post('payments/{tableSession}/confirm', [PaymentController::class, 'confirm'])
        ->whereNumber('tableSession')->name('payments.confirm');
});
