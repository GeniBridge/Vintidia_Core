<?php

namespace App\Http\Middleware;

use App\Support\Languages;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

/** Interface language: the signed-in user's own choice; before sign-in, the last language used on this browser; else the installation's default. A language switched off falls back to the default. */
class SetLocale
{
    public function handle(Request $request, Closure $next)
    {
        $l = $request->user()?->locale ?? $request->cookie('vx_lang');
        $l = array_key_exists((string) $l, Languages::all()) ? $l : Languages::default();
        app()->setLocale($l);
        Carbon::setLocale($l);
        return $next($request);
    }
}
