<?php

namespace App\Http\Middleware;

use App\Apps\ConnectedPlugin;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** /api/plugin/…: "Authorization: Bearer vs_…", the secret of one connected plugin. */
class PluginAuth
{
    public function handle(Request $r, Closure $next)
    {
        $r->headers->set('Accept', 'application/json');
        $bad = 'plugin-bad:'.$r->ip();
        if (RateLimiter::tooManyAttempts($bad, 20)) return response()->json(['error' => 'too_many_requests'], 429);
        $a = ConnectedPlugin::bySecret($r->bearerToken());
        if (! $a) { RateLimiter::hit($bad, 60); return response()->json(['error' => 'bad_secret'], 401); }
        if (! RateLimiter::attempt("plugin:{$a->id}", 600, fn () => true, 60)) return response()->json(['error' => 'too_many_requests'], 429);
        $r->attributes->set('plugin', $a);
        return $next($r);
    }
}
