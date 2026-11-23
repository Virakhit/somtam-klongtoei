<?php

use App\Http\Controllers\BackOfficeOrderController;
use App\Models\Order;
use Illuminate\Support\Facades\Route;

Route::controller(BackOfficeOrderController::class)->prefix('orders')->name('orders.')->group(function () {
    Route::get('/', 'index')->can('viewAny', Order::class)->name('index');
    Route::get('/notifications', 'notifications')->can('viewAny', Order::class)->name('notifications');
    Route::get('/rounds/{tableSession}/create', 'create')->whereNumber('tableSession')->can('create', Order::class)->name('create');
    Route::post('/rounds/{tableSession}', 'store')->whereNumber('tableSession')->can('create', Order::class)->name('store');
    Route::patch('/{order}/status', 'update')->whereNumber('order')->can('update', 'order')->name('update');
    Route::patch('/{order}/cancel', 'cancel')->whereNumber('order')->can('cancel', 'order')->name('cancel');
});
