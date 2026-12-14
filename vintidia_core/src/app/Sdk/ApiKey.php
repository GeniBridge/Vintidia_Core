<?php

namespace App\Sdk;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/** A key another system uses to read or change plugin data. Only its hash is stored; it is shown once. */
class ApiKey extends Model
{
    protected $guarded = [];
    protected $hidden = ['hash'];

    protected function casts(): array { return ['scopes' => 'array', 'expires_at' => 'datetime', 'last_used_at' => 'datetime', 'revoked_at' => 'datetime']; }

    /** @return array{0: self, 1: string} the key record and the key itself */
    public static function make(string $name, array $scopes, ?\DateTimeInterface $expires, ?int $by): array
    {
        $plain = 'vk_'.Str::random(40);
        return [static::create(['name' => $name, 'start' => substr($plain, 0, 8), 'hash' => hash('sha256', $plain), 'scopes' => array_values($scopes), 'expires_at' => $expires, 'created_by' => $by]), $plain];
    }

    public static function valid(?string $plain): ?self
    {
        if (! $plain || ! str_starts_with($plain, 'vk_')) return null;
        $k = static::where('hash', hash('sha256', $plain))->first();
        return $k && $k->works() ? $k : null;
    }

    public function works(): bool { return $this->revoked_at === null && ($this->expires_at === null || $this->expires_at->isFuture()); }
}
