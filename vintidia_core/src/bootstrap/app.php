<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Dashboard starter: the whole site is the signed-in dashboard (routes/admin.php, "web" group).
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(commands: __DIR__.'/../routes/console.php', health: '/up', then: function () {
        Route::middleware('web')->group(base_path('routes/admin.php'));
        // connected plugins (docs/APPS.md): their own computer or server asks, with the plugin's secret
        Route::prefix('api/plugin')->middleware(\App\Http\Middleware\PluginAuth::class)->group(function () {
            $c = \App\Http\Controllers\PluginApiController::class; $list = '[a-z][a-z0-9_]{0,39}';
            Route::post('hello', [$c, 'hello']); Route::get('pull', [$c, 'pull']); Route::post('bye', [$c, 'bye']);
            Route::post('reply/{id}', [$c, 'reply'])->where('id', '[0-9A-Za-z]{26}');
            Route::get('data/{list}', [$c, 'index'])->where('list', $list); Route::post('data/{list}', [$c, 'store'])->where('list', $list);
            foreach (['get' => 'show', 'patch' => 'update', 'delete' => 'destroy'] as $m => $do) Route::$m('data/{list}/{id}', [$c, $do])->where('list', $list)->whereNumber('id');
        });
        // messages from other systems (docs/SDK.md): no session, the signature is checked in the controller
        Route::post('hooks/{plugin}/{key}', \App\Http\Controllers\HookController::class)->where(['plugin' => '[a-z][a-z0-9_]{1,39}', 'key' => '[a-z][a-z0-9_]{1,39}'])->middleware('throttle:300,1');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // Only the scheme is taken from the proxy header; the visitor IP comes from nginx (X-Real-IP), never from X-Forwarded-For.
        $middleware->redirectGuestsTo('/login');
        $middleware->alias(['module' => \App\Http\Middleware\EnsureModuleOn::class, 'scope' => \App\Http\Middleware\ApiScope::class, 'dev' => \App\Http\Middleware\DevMode::class]);
        $middleware->redirectUsersTo('/');
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);
        $middleware->encryptCookies(except: ['vx_lang', 'vx_nav']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['v', 'own']); // sign-in details of connections
        $exceptions->report(fn (\Throwable $e) => \App\Support\DevErrors::add($e));
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson() || $request->is('api/*', 'hooks/*'));
    })->create();
