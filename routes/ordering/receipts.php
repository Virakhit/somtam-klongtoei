<?php

use App\Http\Controllers\Ordering\ClosedRoundReceiptController;
use App\Http\Middleware\QrOrderHeaders;
use Illuminate\Support\Facades\Route;

Route::middleware(QrOrderHeaders::class)->controller(ClosedRoundReceiptController::class)->group(function () {
    Route::get('/order/{token}/receipt', 'show')->name('ordering.receipts.show');
    Route::get('/order/{token}/receipt/export', 'export')->name('ordering.receipts.export');
});
