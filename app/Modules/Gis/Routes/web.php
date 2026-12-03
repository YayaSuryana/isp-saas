<?php

use App\Modules\Gis\Http\Controllers\AssetImportController;
use App\Modules\Gis\Http\Controllers\MapController;
use Illuminate\Support\Facades\Route;

Route::pattern('kind', 'odc|odp');

/*
 * Network GIS menu (KAK Modul 8). Permissions from docs/rbac.md (Gis:
 * L/B/U/H); an import creates and updates assets, so it needs both.
 */
Route::middleware('auth')->prefix('network-gis')->name('network-gis.')->group(function () {
    Route::get('/', [MapController::class, 'index'])->middleware('permission:gis.view')->name('index');
    Route::get('features', [MapController::class, 'features'])->middleware('permission:gis.view')->name('features');
    Route::get('nearest', [MapController::class, 'nearest'])->middleware('permission:gis.view')->name('nearest');

    Route::middleware(['permission:gis.create', 'permission:gis.update'])->prefix('import')->name('import.')->group(function () {
        Route::get('/', [AssetImportController::class, 'create'])->name('create');
        Route::post('/', [AssetImportController::class, 'store'])->name('store');
        Route::get('template/{kind}', [AssetImportController::class, 'template'])->name('template');
    });
});
