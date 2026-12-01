<?php

use App\Modules\Network\Http\Controllers\PingController;
use Illuminate\Support\Facades\Route;

Route::get('ping', PingController::class)->name('ping');
