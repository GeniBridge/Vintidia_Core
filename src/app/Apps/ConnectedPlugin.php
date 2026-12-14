<?php

namespace App\Apps;

use App\Models\User;
use App\Sdk\Scopes;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * A plugin that runs on its developer's own computer or server and works with this system only through the API.
 * None of its code is ever here. "wanted" = permissions it asks for, "scopes" = those a person approved.
 */
class ConnectedPlugin extends Model
{
    protected $table = 'apps';
    protected $guarded = [];
    protected $hidden = ['secret', 'secret_hash'];
    protected $attributes = ['enabled' => true, 'last_error' => '', 'review' => 'draft'];

    protected function casts(): array { return ['enabled' => 'bool', 'secret' => 'encrypted', 'manifest' => 'array', 'wanted' => 'array', 'scopes' => 'array', 'seen_at' => 'datetime', 'review_at' => 'datetime']; }

    /** A new secret; the old one stops at once. Shown to the person one time. */
    public function newSecret(): string
    {
        $s = 'vs_'.Str::random(48);
        $this->forceFill(['secret' => $s, 'secret_hash' => hash('sha256', $s)]);
        return $s;
    }

    public static function bySecret(?string $s): ?self
    {
        return $s && str_starts_with($s, 'vs_') ? static::where('secret_hash', hash('sha256', $s))->where('enabled', true)->first() : null;
    }

    /** Permissions that count now: approved, still asked for, and still offered by a plugin that is on. @return string[] */
    public function allowed(): array { return array_values(array_intersect($this->scopes ?? [], $this->wanted ?? [], array_keys(Scopes::offered()))); }

    /** Asked for but not approved yet. @return string[] */
    public function waiting(): array { return array_values(array_diff($this->wanted ?? [], $this->scopes ?? [])); }

    /** Running on the developer's computer right now ("php vintidia dev"). */
    public function connected(): bool { return $this->seen_at !== null && $this->seen_at->gt(now()->subSeconds(30)); }

    public function permission(): string { return "app.{$this->handle}.use"; }

    /** Before it is approved only its developer and a Super admin can open it. */
    public function canUse(User $u): bool { return $this->enabled && ($u->isSuper() || $u->id === $this->owner_id || ($this->review === 'approved' && $u->allows($this->permission()))); }

    public function canManage(User $u): bool { return $u->isSuper() || ($u->allows('apps.develop') && $u->id === $this->owner_id); }

    /** A text in the person's language: "Bookings" or {"en": "Bookings", "ar": "الحجوزات"}. */
    public static function text(mixed $t, int $max = 200): string
    {
        if (is_array($t)) $t = $t[app()->getLocale()] ?? $t['en'] ?? reset($t);
        return is_scalar($t) ? mb_substr(trim((string) $t), 0, $max) : '';
    }

    /** Pages shown in the menu: [key, title]. */
    public function menuPages(): array
    {
        return collect($this->manifest['pages'] ?? [])->filter(fn ($p) => $p['menu'] ?? false)->map(fn ($p) => ['key' => $p['key'], 'title' => self::text($p['title'], 40)])->values()->all();
    }

    /** Cards for the dashboard: [key, title, place]. @return array<int, array{key: string, title: string, place: string}> */
    public function cards(): array { return array_map(fn ($c) => ['key' => $c['key'], 'title' => self::text($c['title'], 60), 'place' => $c['place']], $this->manifest['cards'] ?? []); }

    protected static function booted(): void
    {
        static::deleted(fn (self $a) => collect(['app_messages', 'app_records'])->each(fn ($t) => DB::table($t)->where('app_id', $a->id)->delete()));
    }
}
