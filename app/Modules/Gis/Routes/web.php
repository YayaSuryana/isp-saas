<?php

use Illuminate\Support\Facades\Route;

Route::view('network-gis', 'gis::index')->middleware(['auth', 'permission:gis.view'])->name('network-gis.index');
