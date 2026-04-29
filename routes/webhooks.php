<?php

declare(strict_types=1);

use Binotel\Laravel\Http\Controllers\CallCompletedController;
use Binotel\Laravel\Http\Controllers\CallSettingsController;
use Binotel\Laravel\Http\Controllers\WebhookController;
use Illuminate\Support\Facades\Route;

// Уніфікований endpoint — маршрутизує по requestType.
Route::post('/', WebhookController::class)->name('webhook');

// Legacy-роути (backwards compatibility з v0.1).
// Можна видалити, якщо у Binotel-кабінеті ви налаштували лише уніфікований webhook.
Route::post('call-settings', CallSettingsController::class)->name('call-settings');
Route::post('call-completed', CallCompletedController::class)->name('call-completed');
