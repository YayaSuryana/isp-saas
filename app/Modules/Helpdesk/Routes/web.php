<?php

use App\Modules\Helpdesk\Http\Controllers\GamasController;
use App\Modules\Helpdesk\Http\Controllers\TicketController;
use App\Modules\Helpdesk\Models\Gamas;
use Illuminate\Support\Facades\Route;

// Numeric ids only: anything else is a 404, not a database error.
Route::pattern('ticket', '[0-9]+');
Route::pattern('gamas', '[0-9]+');
Route::pattern('broadcast', '[0-9]+');
Route::model('gamas', Gamas::class);

Route::middleware('auth')->group(function () {
    Route::view('help', 'helpdesk::help')->name('help.index');

    Route::prefix('tickets')->name('tickets.')->group(function () {
        Route::get('/', [TicketController::class, 'index'])->middleware('permission:helpdesk.view')->name('index');
        Route::get('create', [TicketController::class, 'create'])->middleware('permission:helpdesk.create')->name('create');
        Route::post('/', [TicketController::class, 'store'])->middleware('permission:helpdesk.create')->name('store');
        Route::get('{ticket}', [TicketController::class, 'show'])->middleware('permission:helpdesk.view')->name('show');
        Route::patch('{ticket}', [TicketController::class, 'update'])->middleware('permission:helpdesk.update')->name('update');
        Route::post('{ticket}/replies', [TicketController::class, 'reply'])->middleware('permission:helpdesk.update')->name('replies.store');

        Route::prefix('gamas')->name('gamas.')->group(function () {
            Route::get('/', [GamasController::class, 'index'])->middleware('permission:helpdesk.view')->name('index');
            Route::get('create', [GamasController::class, 'create'])->middleware('permission:helpdesk.gamas.broadcast')->name('create');
            Route::post('/', [GamasController::class, 'store'])->middleware('permission:helpdesk.gamas.broadcast')->name('store');
            Route::get('{gamas}', [GamasController::class, 'show'])->middleware('permission:helpdesk.view')->name('show');
            Route::post('{gamas}/resolve', [GamasController::class, 'resolve'])->middleware('permission:helpdesk.gamas.broadcast')->name('resolve');
            Route::post('{gamas}/broadcasts/{broadcast}/cancel', [GamasController::class, 'cancel'])->middleware('permission:helpdesk.gamas.broadcast')->name('broadcasts.cancel');
        });
    });
});
