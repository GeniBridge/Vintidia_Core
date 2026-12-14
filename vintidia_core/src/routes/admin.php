<?php

use App\Http\Controllers\Admin\AuthController;
use App\Http\Controllers\Admin\ConnectedPluginController;
use App\Http\Controllers\Admin\ConnectionController;
use App\Http\Controllers\Admin\DeveloperController;
use App\Http\Controllers\Admin\LanguageController;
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
    Route::put('dashboard/layout', [PanelController::class, 'saveLayout'])->middleware('throttle:60,1');
    Route::delete('dashboard/layout', [PanelController::class, 'resetLayout']);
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
    // languages added per installation (System → Languages)
    Route::controller(LanguageController::class)->middleware('can:languages.manage')->group(function () {
        Route::get('languages', 'index');
        Route::post('languages', 'store');
        $code = '[a-z]{2,3}';
        Route::get('languages/{code}', 'edit')->where('code', $code);
        Route::put('languages/{code}', 'update')->where('code', $code);
        Route::delete('languages/{code}', 'destroy')->where('code', $code);
        Route::put('languages/{code}/texts', 'saveTexts')->where('code', $code);
        Route::put('languages/{code}/default', 'makeDefault')->where('code', $code);
    });
    // connected plugins: the controller checks who may manage or open each one
    Route::controller(ConnectedPluginController::class)->group(function () {
        $key = '[a-z][a-z0-9-]{0,39}';
        Route::get('plugins', 'index'); Route::post('plugins', 'store')->middleware('throttle:20,1');
        Route::get('plugins/{id}', 'show')->whereNumber('id'); Route::put('plugins/{id}', 'update')->whereNumber('id'); Route::delete('plugins/{id}', 'destroy')->whereNumber('id');
        Route::post('plugins/{id}/send', 'send')->whereNumber('id')->middleware('throttle:10,1'); Route::post('plugins/{id}/review', 'review')->whereNumber('id');
        Route::get('apps/{handle}/cards/{key}', 'card')->where(['handle' => $key, 'key' => $key])->middleware('throttle:120,1');
        Route::post('plugins/{id}/approve', 'approve')->whereNumber('id'); Route::post('plugins/{id}/secret', 'secret')->whereNumber('id')->middleware('throttle:20,1');
        Route::get('apps/{handle}/{page}', 'page')->where(['handle' => $key, 'page' => $key]);
        Route::post('apps/{handle}/{page}/{action}', 'action')->where(['handle' => $key, 'page' => $key, 'action' => $key])->middleware('throttle:120,1');
    });
    // connections with other systems and API keys (only Super admin)
    Route::controller(ConnectionController::class)->middleware('can:connections.manage')->group(function () {
        $id = ['plugin' => '[a-z][a-z0-9_]{1,39}', 'key' => '[a-z][a-z0-9_]{1,39}'];
        Route::get('connections', 'index');
        Route::get('connections/{plugin}/{key}', 'edit')->where($id);
        Route::put('connections/{plugin}/{key}', 'update')->where($id);
        Route::post('connections/{plugin}/{key}/test', 'test')->where($id)->middleware('throttle:20,1');
        Route::post('connections/{plugin}/{key}/secret', 'newSecret')->where($id)->middleware('throttle:20,1');
        Route::get('api-keys/new', 'createKey');
        Route::post('api-keys', 'storeKey')->middleware('throttle:20,1');
        Route::delete('api-keys/{id}', 'revokeKey')->whereNumber('id');
    });
    // Developer mode (only with CORE_DEV_MODE in .env)
    Route::controller(DeveloperController::class)->middleware(['dev', 'can:modules.manage'])->group(function () {
        $name = ['name' => '[a-z][a-z0-9_]{1,39}'];
        Route::get('developer', 'index');
        Route::get('developer/{name}/check', 'check')->where($name)->middleware('throttle:30,1');
        Route::post('developer/{name}/reload', 'reload')->where($name);
        Route::post('developer/{name}/again', 'again')->where($name);
        Route::post('developer/errors/clear', 'clearErrors');
        Route::post('connections/{plugin}/{key}/event', [ConnectionController::class, 'sendEvent'])->where(['plugin' => '[a-z][a-z0-9_]{1,39}', 'key' => '[a-z][a-z0-9_]{1,39}']);
    });
    // plugins (only Super admin): install, switch on/off, update, uninstall
    Route::controller(ModuleController::class)->middleware('can:modules.manage')->group(function () {
        Route::get('modules', 'index');
        Route::post('plugin-upload', 'upload')->middleware('throttle:10,1');
        Route::post('plugin-upload/install', 'installUpload')->middleware('throttle:10,1');
        Route::post('plugin-upload/discard', 'discardUpload');
        Route::delete('modules/{name}/files', 'deleteFiles')->where('name', '[a-z][a-z0-9_]{1,39}')->middleware('throttle:30,1');
        Route::post('modules/{name}/{action}', 'act')->where(['name' => '[a-z][a-z0-9_]{1,39}', 'action' => 'install|enable|disable|update'])->middleware('throttle:30,1');
        Route::delete('modules/{name}', 'uninstall')->where('name', '[a-z][a-z0-9_]{1,39}')->middleware('throttle:30,1');
    });
});
