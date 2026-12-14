<?php

use Illuminate\Support\Facades\Route;
use Modules\Projects\Http\Controllers\ProjectApiController;

// For other systems, with an API key: /api/v1/projects. Every address names its permission.
Route::controller(ProjectApiController::class)->group(function () {
    Route::get('projects', 'index')->middleware('scope:projects.view');
    Route::post('projects', 'store')->middleware('scope:projects.create');
    Route::patch('projects/{id}', 'update')->whereNumber('id')->middleware('scope:projects.edit');
    Route::get('projects/{id}', 'show')->whereNumber('id')->middleware('scope:projects.view');
});
