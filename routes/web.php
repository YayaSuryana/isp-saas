<?php

use App\Http\Controllers\HealthController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::get('/health', HealthController::class)->name('health');
