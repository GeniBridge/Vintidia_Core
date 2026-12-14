<?php

namespace App\Sdk;

use Illuminate\Database\Eloquent\Model;

/** Log of calls out and events in: address, result and time, never the content. Kept 30 days. */
class Call extends Model
{
    public const UPDATED_AT = null;
    protected $table = 'connection_calls';
    protected $guarded = [];

    public static function add(string $plugin, string $key, string $direction, string $method, string $path, ?int $status, int $ms, string $error = ''): void
    {
        static::create(['plugin' => $plugin, 'key' => $key, 'direction' => $direction, 'method' => $method, 'path' => mb_substr($path, 0, 190), 'status' => $status, 'ms' => $ms, 'error' => mb_substr($error, 0, 190)]);
    }
}
