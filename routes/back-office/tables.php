<?php

use App\Http\Controllers\BackOffice\TableController;
use App\Http\Middleware\RequireTableAccess;
use Illuminate\Support\Facades\Route;

Route::middleware(RequireTableAccess::class)->prefix('tables')->name('tables.')->group(function (): void {
    Route::get('/', [TableController::class, 'index'])->name('index');
    Route::post('/', [TableController::class, 'store'])->name('store');
    Route::get('/{table}/history', [TableController::class, 'history'])->whereNumber('table')->name('history');
    Route::post('/{table}/sessions', [TableController::class, 'open'])->whereNumber('table')->name('sessions.store');
    Route::get('/sessions/{tableSession}/qr', [TableController::class, 'qr'])->whereNumber('tableSession')->name('sessions.qr');
});
