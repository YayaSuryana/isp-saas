<?php

use App\Modules\Device\Http\Controllers\OntController;
use Illuminate\Support\Facades\Route;

Route::pattern('acsDevice', '[0-9]+');

Route::middleware('auth')->prefix('devices')->name('devices.')->controller(OntController::class)->group(function () {
    Route::get('/', 'index')->middleware('permission:device.view')->name('index');
    Route::post('sync', 'sync')->middleware('permission:device.update')->name('sync');
    Route::get('{acsDevice}', 'show')->middleware('permission:device.view')->name('show');
    Route::post('{acsDevice}/wifi', 'wifi')->middleware('permission:device.ont.configure')->name('wifi');
    Route::post('{acsDevice}/reboot', 'reboot')->middleware('permission:device.ont.reboot')->name('reboot');
});
