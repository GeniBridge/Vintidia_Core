<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Who did what in the admin panel. Holds names of things and fields, never values. */
class AdminLog extends Model
{
    public const UPDATED_AT = null;

    protected $guarded = [];

    public static function add(string $action, string $target = '', string $details = ''): void
    {
        $u = auth()->user();
        static::create(['user_id' => $u?->id, 'user_name' => mb_substr((string) $u?->name, 0, 80), 'action' => $action, 'target' => mb_substr($target, 0, 250), 'details' => mb_substr($details, 0, 490), 'ip' => (string) request()->ip()]);
    }
}
