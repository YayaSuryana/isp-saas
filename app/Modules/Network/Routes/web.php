<?php

use Illuminate\Support\Facades\Route;

Route::view('services', 'network::services')->middleware(['auth', 'permission:network.view'])->name('services.index');
