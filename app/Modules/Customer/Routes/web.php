<?php

use App\Modules\Customer\Http\Controllers\CustomerController;
use App\Modules\Customer\Http\Controllers\InternetServiceController;
use App\Modules\Customer\Http\Controllers\Portal\AccountController;
use App\Modules\Customer\Http\Controllers\Portal\HomeController;
use App\Modules\Customer\Http\Controllers\Portal\PasswordResetController;
use Illuminate\Support\Facades\Route;

// Numeric ids only: anything else is a 404, not a database error.
Route::pattern('customer', '[0-9]+');
Route::pattern('internetService', '[0-9]+');

/*
 * Customers menu. Permissions from docs/rbac.md (Customer: L/B/U/H);
 * isolation needs billing.isolate. Services are bound within their
 * customer (scopeBindings).
 */
Route::middleware('auth')->prefix('customers')->name('customers.')->group(function () {
    Route::get('/', [CustomerController::class, 'index'])->middleware('permission:customer.view')->name('index');
    Route::get('create', [CustomerController::class, 'create'])->middleware('permission:customer.create')->name('create');
    Route::post('/', [CustomerController::class, 'store'])->middleware('permission:customer.create')->name('store');
    Route::get('{customer}', [CustomerController::class, 'show'])->middleware('permission:customer.view')->name('show');
    Route::get('{customer}/edit', [CustomerController::class, 'edit'])->middleware('permission:customer.update')->name('edit');
    Route::put('{customer}', [CustomerController::class, 'update'])->middleware('permission:customer.update')->name('update');
    Route::delete('{customer}', [CustomerController::class, 'destroy'])->middleware('permission:customer.delete')->name('destroy');

    Route::scopeBindings()->controller(InternetServiceController::class)->prefix('{customer}/services')->name('services.')->group(function () {
        Route::get('create', 'create')->middleware('permission:customer.create')->name('create');
        Route::post('/', 'store')->middleware('permission:customer.create')->name('store');
        Route::get('{internetService}/edit', 'edit')->middleware('permission:customer.update')->name('edit');
        Route::put('{internetService}', 'update')->middleware('permission:customer.update')->name('update');
        Route::patch('{internetService}/activate', 'activate')->middleware('permission:customer.update')->name('activate');
        Route::patch('{internetService}/terminate', 'terminate')->middleware('permission:customer.update')->name('terminate');
        Route::patch('{internetService}/isolate', 'isolate')->middleware('permission:billing.isolate')->name('isolate');
        Route::patch('{internetService}/restore', 'restore')->middleware('permission:billing.isolate')->name('restore');
    });
});

/*
 * Customer portal (decision PRT-A). Login is the shared /login; other
 * modules add their portal screens under the same middleware.
 */
Route::middleware('guest:web,customer')->group(function () {
    Route::get('lupa-kata-sandi', [PasswordResetController::class, 'create'])->name('portal.password.request');
    Route::post('lupa-kata-sandi', [PasswordResetController::class, 'store'])->middleware('throttle:6,1')->name('portal.password.email');
    Route::get('atur-kata-sandi/{account}/{token}', [PasswordResetController::class, 'edit'])->whereNumber('account')->name('portal.password.reset');
    Route::post('atur-kata-sandi/{account}/{token}', [PasswordResetController::class, 'update'])->whereNumber('account')->middleware('throttle:6,1')->name('portal.password.reset.update');
});

Route::middleware(['auth:customer', 'portal'])->prefix('portal')->name('portal.')->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::get('akun', [AccountController::class, 'show'])->name('account');
    Route::put('akun/kata-sandi', [AccountController::class, 'updatePassword'])->middleware('throttle:6,1')->name('account.password');
    Route::post('keluar', [AccountController::class, 'logout'])->name('logout');
});
