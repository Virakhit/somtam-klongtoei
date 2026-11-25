<?php

use App\Http\Controllers\Ordering\TableServiceCallController;
use App\Http\Middleware\QrOrderHeaders;
use App\Http\Middleware\ThrottleTableServiceCalls;
use Illuminate\Support\Facades\Route;

Route::controller(TableServiceCallController::class)->middleware(QrOrderHeaders::class)
    ->prefix('order/{token}/service-call')->name('ordering.service-calls.')->group(function () {
        Route::get('/', 'show')->middleware(ThrottleTableServiceCalls::with(120, 1, 'service-call-status'))->name('show');
        Route::post('/', 'store')->middleware(ThrottleTableServiceCalls::with(12, 1, 'service-call-send'))->name('store');
    });
