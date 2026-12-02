<?php

use App\Modules\Billing\Http\Controllers\CashierController;
use App\Modules\Billing\Http\Controllers\InvoiceController;
use App\Modules\Billing\Http\Controllers\ReceiptController;
use Illuminate\Support\Facades\Route;

Route::pattern('invoice', '[0-9]+');
Route::pattern('payment', '[0-9]+');

/*
 * Billing menu, "Tagihan & Kasir" tab (decision PAY-J). The "Wallet & Voucher"
 * tab lives in the Wallet module under /billing/wallet.
 */
Route::middleware('auth')->prefix('billing')->name('billing.')->group(function () {
    Route::get('/', [InvoiceController::class, 'index'])->middleware('permission:billing.view|wallet.view')->name('index');
    Route::post('invoices/{invoice}/payments', CashierController::class)->middleware('permission:billing.cashier')->name('invoices.payments.store');
    Route::post('reminders', [InvoiceController::class, 'remind'])->middleware('permission:billing.reminder.send')->name('reminders.store');
    Route::get('payments/{payment}/receipt', [ReceiptController::class, 'staff'])->middleware('permission:billing.view')->name('payments.receipt');
});

// Customer copy of a receipt, linked from the WhatsApp receipt (signed, 30 days).
Route::get('receipts/{tenant}/{payment}', [ReceiptController::class, 'customer'])
    ->where('tenant', '[0-9]+')
    ->middleware(['signed', 'throttle:30,1'])
    ->name('billing.receipts.public');
