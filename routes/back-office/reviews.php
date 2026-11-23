<?php

use App\Http\Controllers\BackOffice\ReviewController;
use App\Models\Review;
use Illuminate\Support\Facades\Route;

Route::get('reviews', [ReviewController::class, 'index'])
    ->can('viewAny', Review::class)
    ->name('reviews.index');

Route::patch('reviews/{review}/reply', [ReviewController::class, 'reply'])
    ->can('reply', 'review')
    ->name('reviews.reply');
