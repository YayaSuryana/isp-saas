<?php

use App\Modules\Network\Http\Controllers\RouterController;
use Illuminate\Support\Facades\Route;

// Numeric ids only: anything else is a 404, not a database error.
Route::pattern('router', '[0-9]+');

/*
 * Services menu (UI Services): routers. Permissions from docs/rbac.md
 * (Network: L/B/U/H). Named services.* so the menu stays active.
 */
Route::middleware('auth')->prefix('services')->name('services.')->controller(RouterController::class)->group(function () {
    Route::get('/', 'index')->middleware('permission:network.view')->name('index');
    Route::post('radius-sync', 'radiusSync')->middleware('permission:network.update')->name('radius-sync');

    Route::get('routers/create', 'create')->middleware('permission:network.create')->name('routers.create');
    Route::post('routers', 'store')->middleware('permission:network.create')->name('routers.store');
    Route::get('routers/{router}', 'show')->middleware('permission:network.view')->name('routers.show');
    Route::get('routers/{router}/edit', 'edit')->middleware('permission:network.update')->name('routers.edit');
    Route::put('routers/{router}', 'update')->middleware('permission:network.update')->name('routers.update');
    Route::delete('routers/{router}', 'destroy')->middleware('permission:network.delete')->name('routers.destroy');
    Route::post('routers/{router}/test', 'test')->middleware('permission:network.view')->name('routers.test');
    Route::post('routers/{router}/sync', 'sync')->middleware('permission:network.update')->name('routers.sync');
});
