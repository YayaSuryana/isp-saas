<?php

use App\Modules\Device\Http\Controllers\OntController;
use App\Modules\Device\Http\Controllers\Portal\DeviceController as PortalDeviceController;
use Illuminate\Support\Facades\Route;

Route::pattern('acsDevice', '[0-9]+');

Route::middleware('auth')->prefix('devices')->name('devices.')->controller(OntController::class)->group(function () {
    Route::get('/', 'index')->middleware('permission:device.view')->name('index');
    Route::post('sync', 'sync')->middleware('permission:device.update')->name('sync');
    Route::get('{acsDevice}', 'show')->middleware('permission:device.view')->name('show');
    Route::post('{acsDevice}/wifi', 'wifi')->middleware('permission:device.ont.configure')->name('wifi');
    Route::post('{acsDevice}/reboot', 'reboot')->middleware('permission:device.ont.reboot')->name('reboot');
});

// Customer portal: Perangkat (decision PRT-F). ONT ids are checked against the logged-in customer.
Route::middleware(['auth:customer', 'portal'])->prefix('portal/perangkat')->name('portal.devices.')->controller(PortalDeviceController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::post('{ont}/status', 'status')->whereNumber('ont')->middleware('throttle:10,1')->name('status');
    Route::put('{ont}/wifi', 'wifi')->whereNumber('ont')->name('wifi');
    Route::post('{ont}/restart', 'reboot')->whereNumber('ont')->name('reboot');
});
