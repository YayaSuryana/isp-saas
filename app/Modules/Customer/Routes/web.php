<?php

use Illuminate\Support\Facades\Route;

Route::view('customers', 'customer::index')->middleware(['auth', 'permission:customer.view'])->name('customers.index');
