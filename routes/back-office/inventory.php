<?php

use App\Http\Controllers\BackOffice\InventoryController;
use App\Http\Controllers\BackOffice\InventoryRecipeController;
use App\Models\Ingredient;
use Illuminate\Support\Facades\Route;

Route::prefix('inventory')->name('inventory.')->can('manage', Ingredient::class)->group(function () {
    Route::controller(InventoryController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/history', 'history')->name('history');
        Route::get('/ingredients/create', 'create')->name('ingredients.create');
        Route::post('/ingredients', 'store')->name('ingredients.store');
        Route::get('/ingredients/{ingredient}/edit', 'edit')->whereNumber('ingredient')->name('ingredients.edit');
        Route::put('/ingredients/{ingredient}', 'update')->whereNumber('ingredient')->name('ingredients.update');
        Route::get('/ingredients/{ingredient}/stock/{kind}', 'stockForm')->whereNumber('ingredient')->name('stock.form');
        Route::post('/ingredients/{ingredient}/stock/{kind}', 'postStock')->whereNumber('ingredient')->name('stock.store');
    });

    Route::controller(InventoryRecipeController::class)->prefix('recipes')->name('recipes.')->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/{menuItem}', 'edit')->whereNumber('menuItem')->name('edit');
        Route::put('/{menuItem}', 'update')->whereNumber('menuItem')->name('update');
    });
});
