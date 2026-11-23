<?php

use App\Http\Controllers\MenuImageController;
use Illuminate\Support\Facades\Route;

Route::get('/menu-images/{filename}', MenuImageController::class)
    ->where('filename', '[A-Za-z0-9]{40}\.(?:jpe?g|png|webp)')
    ->withoutMiddleware('web')
    ->name('menu-images.show');
