<?php

use App\Modules\Billing\Http\Controllers\PaymentWebhookController;
use App\Modules\Billing\Http\Controllers\PingController;
use Illuminate\Support\Facades\Route;

Route::get('ping', PingController::class)->name('ping');

// Payment gateway notifications, one URL per tenant (decision PAY-D). No session, no CSRF.
Route::post('webhooks/{gateway}/{tenant}', PaymentWebhookController::class)
    ->where(['gateway' => '[a-z0-9_-]+', 'tenant' => '[0-9]+'])
    ->middleware('throttle:120,1')
    ->name('webhooks.payment');
