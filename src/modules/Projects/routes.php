<?php

use Illuminate\Support\Facades\Route;
use Modules\Projects\Http\Controllers\ProjectController;

// Loaded by ProjectsServiceProvider inside the signed-in group; every route checks its permission.
Route::controller(ProjectController::class)->group(function () {
    Route::get('projects', 'index')->can('projects.view');
    Route::get('projects/new', 'create')->can('projects.create');
    Route::post('projects', 'store')->can('projects.create');
    Route::get('projects/{id}', 'edit')->whereNumber('id')->can('projects.view');
    Route::put('projects/{id}', 'update')->whereNumber('id')->can('projects.edit');
    Route::delete('projects/{id}', 'destroy')->whereNumber('id')->can('projects.delete');
});
