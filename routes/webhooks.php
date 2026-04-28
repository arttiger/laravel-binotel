<?php

declare(strict_types=1);

use Binotel\Laravel\Http\Controllers\CallCompletedController;
use Binotel\Laravel\Http\Controllers\CallSettingsController;
use Illuminate\Support\Facades\Route;

Route::post('call-settings', CallSettingsController::class)
    ->name('call-settings');

Route::post('call-completed', CallCompletedController::class)
    ->name('call-completed');
