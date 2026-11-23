<?php

use App\Http\Controllers\BackOfficeReportsController;
use Illuminate\Support\Facades\Route;

Route::prefix('reports')->name('reports.')->group(function () {
    Route::get('/', [BackOfficeReportsController::class, 'index'])->name('index');
    Route::get('/export', [BackOfficeReportsController::class, 'export'])->name('export');
});
