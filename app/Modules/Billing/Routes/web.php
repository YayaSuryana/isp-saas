<?php

use Illuminate\Support\Facades\Route;

Route::view('billing', 'billing::index')->middleware(['auth', 'permission:billing.view|wallet.view'])->name('billing.index');
