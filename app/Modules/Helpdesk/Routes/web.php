<?php

use App\Modules\Helpdesk\Http\Controllers\Field\FieldDeviceController;
use App\Modules\Helpdesk\Http\Controllers\Field\FieldReportController;
use App\Modules\Helpdesk\Http\Controllers\Field\FieldTicketController;
use App\Modules\Helpdesk\Http\Controllers\Field\TaskboardController;
use App\Modules\Helpdesk\Http\Controllers\GamasController;
use App\Modules\Helpdesk\Http\Controllers\Portal\TicketController as PortalTicketController;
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

/*
 * Technician screens (S4.7): Teknisi, and Superadmin for testing
 * (middleware `field`). Tickets are found by code within FieldTickets, so
 * another technician's ticket or another tenant's is a 404.
 */
Route::middleware(['auth', 'field', 'permission:helpdesk.view'])->prefix('teknisi')->name('teknisi.')->group(function () {
    Route::pattern('code', 'TIK-[0-9]+');
    Route::pattern('ont', '[0-9]+');
    Route::pattern('attachment', '[0-9]+');

    Route::get('/', [TaskboardController::class, 'index'])->name('index');
    Route::get('gamas', [TaskboardController::class, 'gamas'])->name('gamas');
    Route::get('tiket/{code}', [FieldTicketController::class, 'show'])->name('tickets.show');
    Route::post('tiket/{code}/jarak', [FieldTicketController::class, 'distance'])->middleware('throttle:30,1')->name('tickets.distance');
    Route::get('tiket/{code}/foto/{attachment}', [FieldTicketController::class, 'photo'])->name('tickets.photo');
    Route::get('tiket/{code}/tindakan', [FieldReportController::class, 'create'])->middleware('permission:helpdesk.update')->name('reports.create');
    Route::post('tiket/{code}/tindakan', [FieldReportController::class, 'store'])->middleware('permission:helpdesk.update')->name('reports.store');
    Route::post('tiket/{code}/ont/{ont}/status', [FieldDeviceController::class, 'status'])->middleware('permission:device.view')->name('onts.status');
    Route::post('tiket/{code}/ont/{ont}/reboot', [FieldDeviceController::class, 'reboot'])->middleware('permission:device.ont.reboot')->name('onts.reboot');
});

// Customer portal: Bantuan (decision PRT-G). Tickets are looked up within the logged-in customer.
Route::middleware(['auth:customer', 'portal'])->prefix('portal/bantuan')->name('portal.tickets.')->controller(PortalTicketController::class)->group(function () {
    Route::get('/', 'index')->name('index');
    Route::get('baru', 'create')->name('create');
    Route::post('/', 'store')->middleware('throttle:10,1')->name('store');
    Route::get('{code}', 'show')->where('code', 'TIK-[0-9]+')->name('show');
    Route::post('{code}/balas', 'reply')->where('code', 'TIK-[0-9]+')->middleware('throttle:20,1')->name('reply');
});
