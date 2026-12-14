<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Pages that exist only in Developer mode (CORE_DEV_MODE in .env). */
class DevMode
{
    public function handle(Request $r, Closure $next) { abort_unless(config('core.dev'), 404); return $next($r); }
}
