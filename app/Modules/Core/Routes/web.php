<?php

use App\Modules\Core\Http\Controllers\Auth\SessionController;
use App\Modules\Core\Http\Controllers\Settings\AreaController;
use App\Modules\Core\Http\Controllers\Settings\BranchController;
use App\Modules\Core\Http\Controllers\Settings\OverviewController;
use App\Modules\Core\Http\Controllers\Settings\SettingController;
use App\Modules\Core\Http\Controllers\Settings\TenantController;
use App\Modules\Core\Http\Controllers\Settings\UserController;
use App\Modules\Core\Http\Controllers\SystemStatusController;
use App\Modules\Core\Models\Branch;
use App\Modules\Core\Models\Tenant;
use Illuminate\Support\Facades\Route;

// Numeric ids only: anything else is a 404, not a database error.
Route::pattern('tenant', '[0-9]+');
Route::pattern('branch', '[0-9]+');
Route::pattern('area', '[0-9]+');
Route::pattern('user', '[0-9]+');
Route::pattern('setting', '[0-9]+');
Route::pattern('alert', '[0-9]+');

Route::middleware('guest:web,customer')->group(function () {
    Route::view('login', 'core::auth.login')->name('login');
    Route::view('teknisi/login', 'core::auth.teknisi-login')->name('teknisi.login');
    Route::post('login', [SessionController::class, 'store'])->name('login.store');
});

Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::get('system-status', [SystemStatusController::class, 'index'])->name('system-status.index');
    Route::post('system-status/alerts/{alert}/retry', [SystemStatusController::class, 'retry'])->middleware('permission:core.alerts.manage')->name('system-status.alerts.retry');
    Route::post('system-status/alerts/{alert}/dismiss', [SystemStatusController::class, 'dismiss'])->middleware('permission:core.alerts.manage')->name('system-status.alerts.dismiss');
    Route::view('search', 'core::search')->name('search');
});

/*
 * Settings (S2.5). Every route needs core.<action> (docs/rbac.md); policies
 * add Superadmin-only tenants, branch scope (K6), and the Superadmin account
 * rule for users.
 */
Route::middleware('auth')->prefix('settings')->name('settings.')->group(function () {
    Route::get('/', OverviewController::class)->middleware('permission:core.view')->name('index');

    Route::controller(TenantController::class)->prefix('tenants')->name('tenants.')->group(function () {
        Route::get('/', 'index')->middleware('can:viewAny,'.Tenant::class)->name('index');
        Route::get('create', 'create')->middleware('can:create,'.Tenant::class)->name('create');
        Route::post('/', 'store')->middleware('can:create,'.Tenant::class)->name('store');
        Route::get('{tenant}/edit', 'edit')->middleware('can:update,tenant')->name('edit');
        Route::put('{tenant}', 'update')->middleware('can:update,tenant')->name('update');
        Route::delete('{tenant}', 'destroy')->middleware('can:delete,tenant')->name('destroy');
    });

    Route::controller(BranchController::class)->prefix('branches')->name('branches.')->group(function () {
        Route::get('/', 'index')->middleware('permission:core.view')->name('index');
        Route::get('create', 'create')->middleware('can:create,'.Branch::class)->name('create');
        Route::post('/', 'store')->middleware('can:create,'.Branch::class)->name('store');
        Route::get('{branch}/edit', 'edit')->middleware('can:update,branch')->name('edit');
        Route::put('{branch}', 'update')->middleware('can:update,branch')->name('update');
        Route::delete('{branch}', 'destroy')->middleware('can:delete,branch')->name('destroy');
    });

    Route::controller(AreaController::class)->prefix('areas')->name('areas.')->group(function () {
        Route::get('/', 'index')->middleware('permission:core.view')->name('index');
        Route::get('create', 'create')->middleware('permission:core.create')->name('create');
        Route::post('/', 'store')->middleware('permission:core.create')->name('store');
        Route::get('{area}/edit', 'edit')->middleware('permission:core.update')->name('edit');
        Route::put('{area}', 'update')->middleware('permission:core.update')->name('update');
        Route::delete('{area}', 'destroy')->middleware('permission:core.delete')->name('destroy');
    });

    Route::controller(UserController::class)->prefix('users')->name('users.')->group(function () {
        Route::get('/', 'index')->middleware('permission:core.view')->name('index');
        Route::get('create', 'create')->middleware('permission:core.create')->name('create');
        Route::post('/', 'store')->middleware('permission:core.create')->name('store');
        Route::get('{user}/edit', 'edit')->middleware('can:update,user')->name('edit');
        Route::put('{user}', 'update')->middleware('can:update,user')->name('update');
        Route::patch('{user}/deactivate', 'deactivate')->middleware('can:changeStatus,user')->name('deactivate');
        Route::patch('{user}/activate', 'activate')->middleware('can:changeStatus,user')->name('activate');
    });

    Route::controller(SettingController::class)->prefix('values')->name('values.')->group(function () {
        Route::get('/', 'index')->middleware('permission:core.view')->name('index');
        Route::get('create', 'create')->middleware('permission:core.create')->name('create');
        Route::post('/', 'store')->middleware('permission:core.create')->name('store');
        Route::get('{setting}/edit', 'edit')->middleware('permission:core.update')->name('edit');
        Route::put('{setting}', 'update')->middleware('permission:core.update')->name('update');
        Route::delete('{setting}', 'destroy')->middleware('permission:core.delete')->name('destroy');
    });
});
