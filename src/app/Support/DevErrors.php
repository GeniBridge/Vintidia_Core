<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;

/** Developer mode: the last 20 errors, shown in Tools → Developer. Off: nothing is kept. */
class DevErrors
{
    public static function add(\Throwable $e): void
    {
        if (! config('core.dev')) return;
        try {
            // the plugin's own line is more useful than the framework's
            $at = collect([['file' => $e->getFile(), 'line' => $e->getLine()], ...$e->getTrace()])->first(fn ($t) => isset($t['file']) && (preg_match('#/(modules|plugins)/#', $t['file']) || (\App\Modules\Modules::devDir() && str_starts_with($t['file'], \App\Modules\Modules::devDir())))) ?? ['file' => $e->getFile(), 'line' => $e->getLine()];
            Cache::put('dev-errors', array_slice([['at' => time(), 'type' => class_basename($e), 'text' => mb_substr($e->getMessage(), 0, 400), 'file' => implode('/', array_slice(explode('/', $at['file']), -3)).':'.$at['line'], 'url' => app()->runningInConsole() ? 'artisan' : request()->method().' /'.request()->path()], ...self::all()], 0, 20), 86400);
        } catch (\Throwable) {
        }
    }

    public static function all(): array { return (array) Cache::get('dev-errors', []); }

    public static function clear(): void { Cache::forget('dev-errors'); }
}
