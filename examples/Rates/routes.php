<?php

use Illuminate\Support\Facades\Route;
use Modules\Rates\Http\Controllers\RateController;

Route::get('rates', [RateController::class, 'index'])->can('rates.view');
Route::post('rates', [RateController::class, 'refresh'])->can('rates.edit')->middleware('throttle:6,1');
