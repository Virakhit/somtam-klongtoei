<?php

use App\Http\Controllers\BackOffice\SystemErrorAlertController;
use Illuminate\Support\Facades\Route;

Route::get('system-alerts', SystemErrorAlertController::class)
    ->can('view-system-alerts')->name('system-alerts.index');
