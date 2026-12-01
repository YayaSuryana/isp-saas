<?php

use Illuminate\Support\Facades\Route;

Route::middleware('auth')->group(function () {
    Route::view('tickets', 'helpdesk::tickets')->middleware('permission:helpdesk.view')->name('tickets.index');
    Route::view('help', 'helpdesk::help')->name('help.index');
});
