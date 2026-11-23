<?php

use App\Http\Controllers\BackOffice\PromotionController;
use App\Http\Middleware\EnsurePromotionManager;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth', EnsurePromotionManager::class])
    ->prefix('promotions')->name('promotions.')
    ->where(['promotion' => '[0-9]+'])
    ->group(function () {
        Route::get('/', [PromotionController::class, 'index'])->name('index');
        Route::get('/create', [PromotionController::class, 'create'])->name('create');
        Route::post('/', [PromotionController::class, 'store'])->name('store');
        Route::get('/{promotion}/edit', [PromotionController::class, 'edit'])->name('edit');
        Route::put('/{promotion}', [PromotionController::class, 'update'])->name('update');
        Route::patch('/{promotion}/status', [PromotionController::class, 'updateStatus'])->name('status');
    });
