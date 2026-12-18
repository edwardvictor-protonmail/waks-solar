<?php

use App\Http\Controllers\PaymentWebhookController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::post('/payment-webhooks/{provider}', [PaymentWebhookController::class, 'receive'])
    ->middleware('throttle:60,1')
    ->name('payments.webhooks.receive');

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');
