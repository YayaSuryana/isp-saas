<?php

use App\Modules\Reporting\Http\Controllers\DashboardController;
use App\Modules\Reporting\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;

Route::pattern('export', '[0-9]+');

Route::get('dashboard', DashboardController::class)->middleware('auth')->name('dashboard');

/*
 * Exports (reporting.export; each type also checks its module's view
 * permission). The download link is signed and expires (EXP-D).
 */
Route::middleware(['auth', 'permission:reporting.export'])->prefix('exports')->name('exports.')->group(function () {
    Route::get('/', [ExportController::class, 'index'])->name('index');
    Route::post('/', [ExportController::class, 'store'])->name('store');
    Route::get('status', [ExportController::class, 'status'])->name('status');
    Route::get('{export}/download', [ExportController::class, 'download'])->middleware('signed')->name('download');
});
