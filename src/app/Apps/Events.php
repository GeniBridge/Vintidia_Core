<?php

namespace App\Apps;

use App\Modules\Modules;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/** Tells connected plugins that something happened. A plugin offers an event with $this->event('project.created', 'projects.view'). */
class Events
{
    /** @return array<string, string> event => permission a plugin needs to receive it */
    public static function offered(): array { return collect(app(Modules::class)->on('events'))->pluck('can', 'name')->all(); }

    public static function fire(string $name, array $data): void
    {
        if (! Schema::hasTable('apps') || ! ($can = self::offered()[$name] ?? null)) return;
        foreach (ConnectedPlugin::where('enabled', true)->get() as $a) {
            if (! in_array($name, $a->manifest['events'] ?? [], true) || ! in_array($can, $a->allowed(), true)) continue;
            $id = (string) Str::ulid();
            DB::table('app_messages')->insert(['id' => $id, 'app_id' => $a->id, 'kind' => 'event', 'status' => 'waiting', 'next_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                'body' => json_encode(['id' => $id, 'event' => $name, 'at' => now()->toIso8601String(), 'data' => $data], JSON_UNESCAPED_UNICODE)]);
        }
    }

    /** Every minute: live plugins get their events; after a failure again later, for one day. Plugins being developed fetch their own. */
    public static function send(Bridge $bridge): void
    {
        DB::table('app_messages')->where('created_at', '<', now()->subDay())->delete();
        $due = DB::table('app_messages')->where('kind', 'event')->where('status', 'waiting')->where('next_at', '<=', now())->orderBy('id')->limit(100)->get();
        $apps = ConnectedPlugin::whereIn('id', $due->pluck('app_id')->unique())->get()->keyBy('id');
        foreach ($due as $m) {
            $a = $apps[$m->app_id] ?? null;
            if (! $a?->enabled || ! $a->url || $a->connected()) continue;
            try {
                $bridge->ask($a, 'event', json_decode($m->body, true));
                DB::table('app_messages')->where('id', $m->id)->delete();
            } catch (PluginOffline) {
                DB::table('app_messages')->where('id', $m->id)->update(['tries' => $m->tries + 1, 'next_at' => now()->addMinutes(min(240, 2 ** ($m->tries + 1)))]);
            }
        }
    }
}
