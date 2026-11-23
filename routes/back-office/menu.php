<?php

use App\Http\Controllers\BackOffice\MenuItemController;
use App\Models\MenuItem;
use Illuminate\Support\Facades\Route;

Route::controller(MenuItemController::class)->prefix('menu')->name('menu.')->group(function () {
    Route::get('/', 'index')->can('viewAny', MenuItem::class)->name('index');
    Route::get('/create', 'create')->can('create', MenuItem::class)->name('create');
    Route::post('/', 'store')->can('create', MenuItem::class)->name('store');
    Route::get('/{menuItem}/edit', 'edit')->whereNumber('menuItem')->can('update', 'menuItem')->name('edit');
    Route::put('/{menuItem}', 'update')->whereNumber('menuItem')->can('update', 'menuItem')->name('update');
    Route::patch('/{menuItem}/availability', 'availability')->whereNumber('menuItem')->can('changeAvailability', 'menuItem')->name('availability');
    Route::delete('/{menuItem}', 'destroy')->whereNumber('menuItem')->can('delete', 'menuItem')->name('destroy');
});
