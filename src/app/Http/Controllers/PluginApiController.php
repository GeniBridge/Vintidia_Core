<?php

namespace App\Http\Controllers;

use App\Apps\Bridge;
use App\Apps\ConnectedPlugin;
use App\Apps\Events;
use App\Apps\Page;
use App\Sdk\Scopes;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** What the Vintidia SDK talks to: say hello, fetch questions and answer them, and keep records. The secret says which plugin it is. */
class PluginApiController extends Controller
{
    private const RECORDS = 10000;
    private const LISTS = 20;

    private function plugin(Request $r): ConnectedPlugin { return $r->attributes->get('plugin'); }

    /** The plugin describes itself (vintidia.json). New permissions wait for a person's approval. */
    public function hello(Request $r)
    {
        $a = $this->plugin($r); $d = $r->all(); $bad = [];
        $pages = [];
        foreach (is_array($d['pages'] ?? null) ? array_slice($d['pages'], 0, 30) : [] as $p) {
            if (! Page::key($p['key'] ?? null)) { $bad[] = 'pages: "key" must look like new-booking'; continue; }
            $pages[] = ['key' => $p['key'], 'title' => $p['title'] ?? $p['key'], 'menu' => (bool) ($p['menu'] ?? false)];
        }
        if (! collect($pages)->contains('key', 'home')) $bad[] = 'pages: a page with the key "home" is missing';
        $cards = [];
        foreach (is_array($d['cards'] ?? null) ? array_slice($d['cards'], 0, 5) : [] as $c) {
            if (! Page::key($c['key'] ?? null)) { $bad[] = 'cards: "key" must look like open-tasks'; continue; }
            $cards[] = ['key' => $c['key'], 'title' => $c['title'] ?? $c['key'], 'place' => ($c['place'] ?? '') === 'side' ? 'side' : 'main'];
        }
        $offered = array_keys(Scopes::offered()); $events = Events::offered();
        $wanted = array_values(array_unique(array_filter((array) ($d['permissions'] ?? []), 'is_string')));
        $listen = array_values(array_unique(array_filter((array) ($d['events'] ?? []), 'is_string')));
        foreach (array_diff($wanted, $offered) as $x) $bad[] = "permissions: \"$x\" does not exist here. Available: ".(implode(', ', $offered) ?: 'none');
        foreach ($listen as $e) {
            if (! isset($events[$e])) $bad[] = "events: \"$e\" does not exist here. Available: ".(implode(', ', array_keys($events)) ?: 'none');
            elseif (! in_array($events[$e], $wanted, true)) $bad[] = "events: \"$e\" needs the permission \"{$events[$e]}\"";
        }
        if ($bad) return response()->json(['error' => 'vintidia_json', 'problems' => array_values(array_unique($bad))], 422);
        $a->forceFill(['name' => ConnectedPlugin::text($d['name'] ?? $a->name, 60) ?: $a->name, 'description' => ConnectedPlugin::text($d['description'] ?? '', 200), 'manifest' => ['pages' => $pages, 'cards' => $cards, 'events' => $listen, 'name' => $d['name'] ?? $a->name],
            'wanted' => $wanted, 'last_error' => '']);
        if ($a->review === 'approved' && array_diff($wanted, $a->scopes ?? [])) $a->review = 'draft'; // it wants more than what was reviewed
        $a->save();
        return response()->json(['plugin' => $a->handle, 'open' => url("/apps/{$a->handle}/home"), 'waiting' => $a->waiting(), 'approve' => url("/plugins/{$a->id}")]);
    }

    /** Long wait for the next question; only for a plugin on its developer's computer. */
    public function pull(Request $r)
    {
        $a = $this->plugin($r);
        DB::table('apps')->where('id', $a->id)->update(['seen_at' => now()]);
        for ($end = microtime(true) + min(15, max(0, (int) $r->query('wait', 15))); ; usleep(120000)) {
            $m = DB::table('app_messages')->where('app_id', $a->id)->where('status', 'waiting')->where(fn ($q) => $q->whereNull('next_at')->orWhere('next_at', '<=', now()))->orderBy('id')->first();
            if ($m && DB::table('app_messages')->where('id', $m->id)->where('status', 'waiting')->update(['status' => 'taken', 'tries' => $m->tries + 1, 'updated_at' => now()])) {
                return response()->json(['id' => $m->id, 'question' => ['kind' => $m->kind] + json_decode($m->body, true)]);
            }
            if (microtime(true) >= $end) break;
        }
        // an event taken but never answered goes back in the line
        DB::table('app_messages')->where('app_id', $a->id)->where('kind', 'event')->where('status', 'taken')->where('updated_at', '<', now()->subMinute())->update(['status' => 'waiting', 'next_at' => now()]);
        return response()->json(['id' => null]);
    }

    public function reply(Request $r, string $id)
    {
        $a = $this->plugin($r); $body = $r->getContent();
        if (strlen($body) > Bridge::MAX) return response()->json(['error' => 'too_big'], 413);
        $m = DB::table('app_messages')->where('id', $id)->where('app_id', $a->id)->where('status', 'taken')->first();
        if (! $m) return response()->json(['error' => 'too_late'], 410);
        if ($m->kind === 'event') {
            $failed = isset(json_decode($body, true)['error']);
            if (! $failed) DB::table('app_messages')->where('id', $id)->delete();
            else DB::table('app_messages')->where('id', $id)->update(['status' => $m->tries >= 10 ? 'failed' : 'waiting', 'next_at' => now()->addSeconds(min(3600, 10 * 2 ** $m->tries))]);
        } else DB::table('app_messages')->where('id', $id)->update(['status' => 'done', 'reply' => $body, 'updated_at' => now()]);
        return response()->json(['ok' => true]);
    }

    /** The plugin stops: pages say so at once. */
    public function bye(Request $r) { DB::table('apps')->where('id', $this->plugin($r)->id)->update(['seen_at' => null]); return response()->json(['ok' => true]); }

    /* ---------- records: the plugin's own storage, no tables and no migrations ---------- */

    private function records(Request $r, string $list) { return DB::table('app_records')->where('app_id', $this->plugin($r)->id)->where('list', $list); }

    private function out(object $x): array { return ['id' => $x->id] + json_decode($x->data, true) + ['created_at' => $x->created_at, 'updated_at' => $x->updated_at]; }

    private function data(Request $r): array
    {
        $d = collect($r->json()->all())->except(['id', 'created_at', 'updated_at'])->all();
        foreach (array_keys($d) as $k) abort_unless(is_string($k) && preg_match('/^[a-z][a-z0-9_]{0,39}$/', $k), response()->json(['error' => 'bad_name', 'name' => $k], 422));
        abort_if($d === [] || count($d) > 60 || strlen((string) json_encode($d)) > 32768, response()->json(['error' => 'bad_record'], 422));
        return $d;
    }

    public function index(Request $r, string $list)
    {
        $q = $this->records($r, $list);
        $json = fn (string $k) => DB::getDriverName() === 'sqlite' ? "json_extract(data, '$.$k')" : "data::json->>'$k'"; // $k is checked: letters, digits and _
        foreach ((array) $r->query('where', []) as $k => $v) if (preg_match('/^[a-z][a-z0-9_]{0,39}$/', (string) $k) && is_scalar($v)) $q->whereRaw('cast('.$json($k).' as text) = ?', [(string) $v]);
        $sort = (string) $r->query('sort', ''); $down = str_starts_with($sort, '-'); $sort = ltrim($sort, '-');
        $total = (clone $q)->count();
        if (preg_match('/^[a-z][a-z0-9_]{0,39}$/', $sort) && $sort !== 'id') $q->orderByRaw($json($sort).($down ? ' desc' : ' asc'));
        $q->orderBy('id', $sort === 'id' && ! $down ? 'asc' : 'desc');
        $size = min(200, max(1, (int) $r->query('size', 50))); $page = max(1, (int) $r->query('page', 1));
        return response()->json(['data' => $q->forPage($page, $size)->get()->map(fn ($x) => $this->out($x)), 'total' => $total]);
    }

    public function show(Request $r, string $list, int $id)
    {
        $x = $this->records($r, $list)->where('id', $id)->first();
        return $x ? response()->json(['data' => $this->out($x)]) : response()->json(['error' => 'not_found'], 404);
    }

    public function store(Request $r, string $list)
    {
        $a = $this->plugin($r); $all = DB::table('app_records')->where('app_id', $a->id);
        if ((clone $all)->count() >= self::RECORDS) return response()->json(['error' => 'full', 'limit' => self::RECORDS], 422);
        if (! (clone $all)->where('list', $list)->exists() && (clone $all)->distinct()->count('list') >= self::LISTS) return response()->json(['error' => 'too_many_lists', 'limit' => self::LISTS], 422);
        $id = DB::table('app_records')->insertGetId(['app_id' => $a->id, 'list' => $list, 'data' => json_encode($this->data($r), JSON_UNESCAPED_UNICODE), 'created_at' => now(), 'updated_at' => now()]);
        return response()->json(['data' => $this->out($this->records($r, $list)->where('id', $id)->first())], 201);
    }

    /** Only the values sent are changed. */
    public function update(Request $r, string $list, int $id)
    {
        $x = $this->records($r, $list)->where('id', $id)->first();
        if (! $x) return response()->json(['error' => 'not_found'], 404);
        $d = array_merge(json_decode($x->data, true), $this->data($r));
        if (strlen((string) json_encode($d)) > 32768) return response()->json(['error' => 'bad_record'], 422);
        $this->records($r, $list)->where('id', $id)->update(['data' => json_encode($d, JSON_UNESCAPED_UNICODE), 'updated_at' => now()]);
        return $this->show($r, $list, $id);
    }

    public function destroy(Request $r, string $list, int $id)
    {
        return $this->records($r, $list)->where('id', $id)->delete() ? response()->json(['ok' => true]) : response()->json(['error' => 'not_found'], 404);
    }
}
