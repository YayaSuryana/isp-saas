<?php

use App\Modules\Wallet\Http\Controllers\DepositController;
use App\Modules\Wallet\Http\Controllers\TopUpController;
use App\Modules\Wallet\Http\Controllers\VoucherBatchController;
use Illuminate\Support\Facades\Route;

// Numeric ids only: anything else is a 404, not a database error.
Route::pattern('wallet', '[0-9]+');
Route::pattern('batch', '[0-9]+');

/*
 * Billing menu (S3.7): reseller deposits and vouchers, the "Wallet & Voucher"
 * tab. Named billing.* so the Billing menu stays active. /billing itself is
 * the invoice tab of the Billing module (decision PAY-J).
 */
Route::middleware('auth')->prefix('billing')->name('billing.')->group(function () {
    Route::get('wallet', DepositController::class)->middleware('permission:wallet.view')->name('wallet.index');

    Route::post('wallets/{wallet}/topups', TopUpController::class)
        ->middleware('can:topup,wallet')->name('wallets.topups.store');

    Route::post('wallets/{wallet}/voucher-batches', [VoucherBatchController::class, 'store'])
        ->middleware('can:generateVouchers,wallet')->name('voucher-batches.store');

    Route::get('voucher-batches/progress/{requestId}', [VoucherBatchController::class, 'progress'])
        ->middleware('permission:wallet.view')->name('voucher-batches.progress');
    Route::get('voucher-batches/progress/{requestId}/status', [VoucherBatchController::class, 'progressJson'])
        ->middleware('permission:wallet.view')->name('voucher-batches.progress.status');

    Route::get('voucher-batches/{batch}', [VoucherBatchController::class, 'show'])
        ->middleware('can:view,batch')->name('voucher-batches.show');
});
