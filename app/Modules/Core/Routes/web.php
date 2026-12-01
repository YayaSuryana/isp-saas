<?php

use App\Modules\Core\Http\Controllers\Auth\SessionController;
use Illuminate\Support\Facades\Route;

Route::middleware('guest')->group(function () {
    Route::view('login', 'core::auth.login')->name('login');
    Route::post('login', [SessionController::class, 'store'])->name('login.store');
});

Route::post('logout', [SessionController::class, 'destroy'])->middleware('auth')->name('logout');

Route::middleware('auth')->group(function () {
    Route::view('settings', 'core::settings')->middleware('permission:core.view')->name('settings.index');
    Route::view('system-status', 'core::system-status')->name('system-status.index');
    Route::view('search', 'core::search')->name('search');
});
