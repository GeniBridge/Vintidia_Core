<?php

namespace App\Http\Middleware;

use App\Apps\ConnectedPlugin;
use App\Sdk\ApiKey;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

/** /api/v1/…: "Authorization: Bearer vk_…". Every address must name the permission it needs (->middleware('scope:projects.view')). */
class ApiKeyAuth
{
    public function handle(Request $r, Closure $next)
    {
        $r->headers->set('Accept', 'application/json');
        $bad = 'api-bad:'.$r->ip();
        if (RateLimiter::tooManyAttempts($bad, 20)) return $this->no(429, 'too_many_requests');
        // a connected plugin uses its secret here too, with the permissions a person approved
        if ($a = ConnectedPlugin::bySecret($r->bearerToken())) return $this->go($r, $next, "plugin:{$a->id}", 600, $a->allowed());
        $k = ApiKey::valid($r->bearerToken());
        if (! $k) { RateLimiter::hit($bad, 60); return $this->no(401, 'bad_key'); }
        if (! $k->last_used_at || $k->last_used_at->lt(now()->subMinute())) $k->forceFill(['last_used_at' => now()])->saveQuietly();
        return $this->go($r, $next, "api-key:{$k->id}", 120, $k->scopes);
    }

    private function go(Request $r, Closure $next, string $who, int $most, array $scopes)
    {
        if (! RateLimiter::attempt($who, $most, fn () => true, 60)) return $this->no(429, 'too_many_requests')->header('Retry-After', RateLimiter::availableIn($who));
        $need = collect($r->route()->gatherMiddleware())->filter(fn ($m) => is_string($m) && str_starts_with($m, 'scope:'))->flatMap(fn ($m) => explode(',', substr($m, 6)));
        if ($need->isEmpty() || $need->diff($scopes)->isNotEmpty()) return $this->no(403, 'not_allowed');
        return $next($r);
    }

    private function no(int $status, string $word) { return response()->json(['error' => $word], $status); }
}
