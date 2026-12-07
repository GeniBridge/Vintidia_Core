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
    })
    ->withMiddleware(function (Middleware $middleware): void {
        // Only the scheme is taken from the proxy header; the visitor IP comes from nginx (X-Real-IP), never from X-Forwarded-For.
        $middleware->redirectGuestsTo('/login');
        $middleware->alias(['module' => \App\Http\Middleware\EnsureModuleOn::class]);
        $middleware->redirectUsersTo('/');
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
        $middleware->appendToGroup('web', \App\Http\Middleware\SetLocale::class);
        $middleware->encryptCookies(except: ['vx_lang', 'vx_nav']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->expectsJson());
    })->create();
