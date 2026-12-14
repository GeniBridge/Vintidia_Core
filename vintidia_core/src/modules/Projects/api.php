<?php

use Illuminate\Support\Facades\Route;
use Modules\Projects\Http\Controllers\ProjectApiController;

// For other systems, with an API key: /api/v1/projects. Every address names its permission.
Route::controller(ProjectApiController::class)->group(function () {
    Route::get('projects', 'index')->middleware('scope:projects.view');
    Route::get('projects/{id}', 'show')->whereNumber('id')->middleware('scope:projects.view');
});
