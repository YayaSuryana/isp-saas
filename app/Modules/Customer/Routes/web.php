<?php

use App\Modules\Customer\Http\Controllers\CustomerController;
use App\Modules\Customer\Http\Controllers\InternetServiceController;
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
