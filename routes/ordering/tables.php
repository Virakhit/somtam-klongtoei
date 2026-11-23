<?php

use App\Http\Controllers\Ordering\TableQrController;
use Illuminate\Support\Facades\Route;

Route::get('/order/{token}', TableQrController::class)->name('ordering.tables.resolve');
