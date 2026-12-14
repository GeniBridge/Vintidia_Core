<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Names the permission an API address needs; ApiKeyAuth checks it. */
class ApiScope
{
    public function handle(Request $r, Closure $next, string ...$scopes) { return $next($r); }
}
