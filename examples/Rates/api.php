<?php

use Illuminate\Support\Facades\Route;
use Modules\Rates\Http\Controllers\RateController;

Route::get('rates', [RateController::class, 'api'])->middleware('scope:rates.view');
