<?php

use Illuminate\Support\Facades\Route;
use Modules\Bookings\Http\Controllers\BookingController;

Route::controller(BookingController::class)->group(function () {
    Route::get('bookings', 'index')->can('bookings.view');
    Route::get('bookings/new', 'create')->can('bookings.create');
    Route::post('bookings', 'store')->can('bookings.create');
    Route::get('bookings/{id}', 'edit')->whereNumber('id')->can('bookings.view');
    Route::put('bookings/{id}', 'update')->whereNumber('id')->can('bookings.edit');
    Route::delete('bookings/{id}', 'destroy')->whereNumber('id')->can('bookings.delete');
});
