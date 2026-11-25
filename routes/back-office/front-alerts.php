<?php

use App\Http\Controllers\BackOffice\FrontAlertsController;
use App\Models\Order;
use Illuminate\Support\Facades\Route;

Route::controller(FrontAlertsController::class)->prefix('front-alerts')->name('front-alerts.')
    ->can('viewAny', Order::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/calls/{call}/acknowledge', 'acknowledge')->whereNumber('call')->name('acknowledge');
    });
