<?php

use App\Modules\Wallet\Http\Controllers\PingController;
use Illuminate\Support\Facades\Route;

Route::get('ping', PingController::class)->name('ping');
