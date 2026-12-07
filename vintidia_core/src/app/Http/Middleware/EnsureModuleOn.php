<?php

namespace App\Http\Middleware;

use App\Modules\Modules;
use Closure;
use Illuminate\Http\Request;

/** Pages of a plugin answer 404 while the plugin is not installed or switched off. */
class EnsureModuleOn
{
    public function __construct(private Modules $modules) {}

    public function handle(Request $request, Closure $next, string $module)
    {
        abort_unless($this->modules->enabled($module), 404);
        return $next($request);
    }
}
