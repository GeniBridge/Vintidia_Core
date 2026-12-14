<?php

namespace App\Sdk;

use Illuminate\Database\Eloquent\Model;

/** What the Super admin entered for one connection. Secrets are encrypted with this installation's key. For the core only. */
class Connection extends Model
{
    protected $guarded = [];
    protected $hidden = ['secrets', 'webhook_secret'];
    protected $attributes = ['enabled' => false, 'mode' => 'live'];

    protected function casts(): array { return ['enabled' => 'bool', 'secrets' => 'encrypted:array', 'webhook_secret' => 'encrypted', 'last_ok_at' => 'datetime']; }

    public static function for(Spec $s): self { return self::firstOrNew(['plugin' => $s->plugin, 'key' => $s->key]); }

    /** Values of the chosen mode (test or live). */
    public function values(?string $mode = null): array { return $this->secrets[$mode ?? $this->mode] ?? []; }

    public function url(Spec $s): ?string
    {
        if ($s->urlEditable && ! empty($this->values()['url'])) return rtrim($this->values()['url'], '/');
        return $this->mode === 'test' ? $s->testUrl : $s->url;
    }

    /** Everything needed to call out has been entered. Practice mode needs nothing, and works only in Developer mode. */
    public function complete(Spec $s): bool
    {
        if ($this->mode === 'practice') return (bool) config('core.dev');
        foreach (array_keys($s->secrets()) as $k) if (($this->values()[$k] ?? '') === '') return false;
        return $this->url($s) !== null;
    }
}
