<?php

use Illuminate\Support\Facades\Route;

Route::view('dashboard', 'reporting::dashboard')->middleware('auth')->name('dashboard');
