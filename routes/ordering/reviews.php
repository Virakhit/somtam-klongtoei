<?php

use App\Http\Controllers\Ordering\CustomerReviewController;
use Illuminate\Support\Facades\Route;

Route::get('/reviews', CustomerReviewController::class)->name('ordering.reviews.index');
