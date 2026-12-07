<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ModuleController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Middleware\AdminAccount;
use Illuminate\Support\Facades\Route;

// Core pages (Bootstrap / Tabler). Plugin pages are in modules/*/routes.php. Session and CSRF come from the "web" group; see bootstrap/app.php.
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
    // plugins (only Super admin): install, switch on/off, update, uninstall
    Route::controller(ModuleController::class)->middleware('can:modules.manage')->group(function () {
        Route::get('modules', 'index');
        Route::post('modules/{name}/{action}', 'act')->where(['name' => '[a-z][a-z0-9_]{1,39}', 'action' => 'install|enable|disable|update'])->middleware('throttle:30,1');
        Route::delete('modules/{name}', 'uninstall')->where('name', '[a-z][a-z0-9_]{1,39}')->middleware('throttle:30,1');
    });
});
