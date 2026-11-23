<?php

use App\Http\Controllers\BackOffice\KitchenController;
use App\Models\Order;
use Illuminate\Support\Facades\Route;

Route::controller(KitchenController::class)->prefix('kitchen')->name('kitchen.')->group(function () {
    Route::get('/', 'index')->can('viewAny', Order::class)->name('index');
    Route::get('/snapshot', 'snapshot')->can('viewAny', Order::class)->name('snapshot');
});
