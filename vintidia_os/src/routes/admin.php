<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\MarketController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\AdminAccount;
use Illuminate\Support\Facades\Route;

// Vintidia Center (Bootstrap / Tabler). Session and CSRF come from the "web" group; see bootstrap/app.php.
// language: signed-in users keep it as their default; guests (sign-in page) keep it in a cookie
Route::post('language', [AuthController::class, 'language'])->middleware('throttle:30,1');
Route::middleware('guest')->group(function () {
    Route::get('login', [AuthController::class, 'form'])->name('login');
    Route::post('login', [AuthController::class, 'login']);
});
Route::middleware(['auth', 'auth.session', AdminAccount::class])->group(function () {
    Route::get('/', [PanelController::class, 'dashboard']);
    Route::post('logout', [AuthController::class, 'logout']);
    Route::get('account', [AuthController::class, 'profile']);
    Route::put('account', [AuthController::class, 'updateProfile']);
    Route::get('search', [PanelController::class, 'search']);
    Route::post('notifications/seen', [PanelController::class, 'notificationsSeen'])->middleware('throttle:60,1');
    Route::get('settings', [PanelController::class, 'settings'])->can('settings.edit');
    Route::put('settings', [PanelController::class, 'saveSettings'])->can('settings.edit');
    Route::controller(UserController::class)->group(function () {
        Route::get('users', 'index')->can('users.view');
        Route::get('users/new', 'create')->can('users.manage');
        Route::post('users', 'store')->can('users.manage');
        Route::get('users/{id}', 'edit')->whereNumber('id')->can('users.manage');
        Route::put('users/{id}', 'update')->whereNumber('id')->can('users.manage');
        Route::delete('users/{id}', 'destroy')->whereNumber('id')->can('users.manage');
        Route::get('roles', 'roles')->can('roles.manage');
        Route::get('roles/new', 'createRole')->can('roles.manage');
        Route::post('roles', 'storeRole')->can('roles.manage');
        Route::get('roles/{id}', 'editRole')->whereNumber('id')->can('roles.manage');
        Route::put('roles/{id}', 'updateRole')->whereNumber('id')->can('roles.manage');
        Route::delete('roles/{id}', 'destroyRole')->whereNumber('id')->can('roles.manage');
        Route::get('activity', 'activity')->can('activity.view');
    });
    Route::controller(MarketController::class)->group(function () {
        Route::get('countries', 'countries')->can('countries.view');
        Route::get('countries/new', 'createCountry')->can('countries.create');
        Route::post('countries', 'storeCountry')->can('countries.create');
        Route::get('countries/{id}', 'editCountry')->whereNumber('id')->can('countries.view');
        // each part is checked again inside: general, tax, payment methods, company details
        Route::put('countries/{id}', 'updateCountry')->whereNumber('id')->can('countries.view');
        Route::delete('countries/{id}', 'destroyCountry')->whereNumber('id')->can('countries.delete');
        Route::get('projects', 'projects')->can('projects.view');
        Route::get('projects/new', 'createProject')->can('projects.create');
        Route::post('projects', 'storeProject')->can('projects.create');
        Route::get('projects/{id}', 'editProject')->whereNumber('id')->can('projects.view');
        Route::put('projects/{id}', 'updateProject')->whereNumber('id')->can('projects.edit');
        Route::delete('projects/{id}', 'destroyProject')->whereNumber('id')->can('projects.delete');
        Route::post('projects/{id}/countries', 'addCountry')->whereNumber('id')->can('projects.markets');
        Route::get('projects/{id}/countries/{pc}', 'editMarket')->whereNumber(['id', 'pc'])->can('projects.view');
        Route::put('projects/{id}/countries/{pc}', 'updateMarket')->whereNumber(['id', 'pc'])->can('projects.markets');
        Route::delete('projects/{id}/countries/{pc}', 'removeMarket')->whereNumber(['id', 'pc'])->can('projects.markets');
    });
});
