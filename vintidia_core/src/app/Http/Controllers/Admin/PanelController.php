<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use App\Modules\Modules;
use Illuminate\Http\Request;

/** Dashboard, settings and search. Every number shown comes from the system's own database; plugins that are on add their tiles, cards, steps and search results. */
class PanelController extends Controller
{
    public function dashboard(Request $r, Modules $modules)
    {
        $me = $r->user();
        $mine = fn (array $items) => collect($items)->filter(fn ($x) => $me->can($x['can']))->sortBy('order')->values();
        // activity per day, last 30 days (the page switches between 7, 14 and 30 without reloading)
        $days = [];
        for ($n = 29; $n >= 0; $n--) $days[now()->subDays($n)->toDateString()] = 0;
        if ($me->can('activity.view')) foreach (AdminLog::where('created_at', '>=', now()->subDays(29)->startOfDay())->pluck('created_at') as $d) { $k = $d->toDateString(); if (isset($days[$k])) $days[$k]++; }
        $chart = collect($days)->map(fn ($n, $d) => ['d' => $d, 'label' => \Illuminate\Support\Carbon::parse($d)->translatedFormat('j M'), 'n' => $n])->values();

        $since = now()->subDays(30);
        // setup steps, all read from the database
        $steps = [
            ['Name your system', 'Shown in the browser tab and the top bar', setting('general.name') !== config('app.name'), '/settings', 'settings.edit'],
            ['Add a plugin', 'Install what this system needs', $modules->state() !== [], '/modules', 'modules.manage'],
            ...collect($modules->on('steps'))->map(fn ($s) => [$s['title'], $s['hint'], (bool) ($s['done'])(), $s['url'], $s['can']])->all(),
            ['Invite your team', 'Give each person the roles they need', User::count() > 1, '/users/new', 'users.manage'],
        ];
        $available = $this->cards($me, $modules);
        [$layout, $hidden] = $this->arrange($available, $me->dashboard);
        $run = fn (array $ids) => array_map(fn ($id) => ['data' => ($available[$id]['data'])()] + $available[$id], $ids);
        $this->core = compact('chart', 'steps') + ['done' => collect($steps)->where(2, true)->count()];

        return view('admin.dashboard', [
            'pluginKpis' => $mine($modules->on('kpis'))->map(fn ($k) => [__($k['label']), ...($k['value'])(), $k['icon'], $k['url'], $k['can']])->all(),
            'cards' => ['main' => $run($layout['main']), 'side' => $run($layout['side'])],
            'available' => array_values($available), 'hidden' => $hidden,
            'actions' => collect($modules->on('actions'))->filter(fn ($a) => $me->can($a['can']))->all(),
            'kpi' => [
                'actions' => [AdminLog::where('created_at', '>=', $since)->count(), AdminLog::where('created_at', '>=', now()->subDays(7))->count()],
                'users' => [User::where('is_active', true)->count(), User::where('created_at', '>=', $since)->count(), User::count()],
                'roles' => [Role::count(), Role::where('is_super', false)->count()],
            ],
        ]);
    }

    private array $core = [];

    /** Every card this person may see, core and plugins, by id. Data is read only for the cards shown. */
    private function cards(User $me, Modules $modules): array
    {
        $core = [
            ['id' => 'core.activity', 'title' => 'Activity', 'view' => 'admin.dashboard.activity', 'can' => 'activity.view', 'column' => 'main', 'order' => 0, 'data' => fn () => ['chart' => $this->core['chart']]],
            ['id' => 'core.setup', 'title' => 'Get set up', 'view' => 'admin.dashboard.setup', 'can' => null, 'column' => 'side', 'order' => 0, 'data' => fn () => ['steps' => $this->core['steps'], 'done' => $this->core['done']]],
            ['id' => 'core.team', 'title' => 'Team', 'view' => 'admin.dashboard.team', 'can' => 'users.view', 'column' => 'side', 'order' => 90, 'data' => fn () => ['team' => User::with('roles')->orderByDesc('last_login_at')->take(5)->get()]],
        ];
        // connected plugins: the card is empty at first and asks its plugin after the page is open, so a slow plugin never holds up the dashboard
        $apps = [];
        if (\Illuminate\Support\Facades\Schema::hasTable('apps')) foreach (\App\Apps\ConnectedPlugin::where('enabled', true)->whereNotNull('manifest')->orderBy('name')->get() as $a) if ($a->canUse($me)) foreach ($a->cards() as $c) {
            $apps[] = ['id' => "app.{$a->handle}.{$c['key']}", 'title' => $c['title'], 'view' => 'admin.plugin-card', 'can' => null, 'column' => $c['place'], 'order' => 60, 'data' => fn () => ['a' => $a, 'card' => $c]];
        }
        return collect([...$core, ...$modules->on('cards'), ...$apps])->filter(fn ($c) => $c['can'] === null || $me->can($c['can']))->sortBy('order')->keyBy('id')->all();
    }

    /**
     * The person's saved layout applied to the cards they may see: saved order first,
     * then cards not placed yet (a plugin installed later) at the end of their own column.
     * @return array{0: array{main: string[], side: string[]}, 1: string[]}
     */
    private function arrange(array $available, ?array $saved): array
    {
        $hidden = array_values(array_intersect($saved['hidden'] ?? [], array_keys($available)));
        $placed = []; $layout = ['main' => [], 'side' => []];
        foreach (['main', 'side'] as $col) foreach ($saved[$col] ?? [] as $id) {
            if (isset($available[$id]) && ! isset($placed[$id]) && ! in_array($id, $hidden, true)) { $layout[$col][] = $id; $placed[$id] = true; }
        }
        foreach ($available as $id => $c) if (! isset($placed[$id]) && ! in_array($id, $hidden, true)) $layout[$c['column'] === 'side' ? 'side' : 'main'][] = $id;
        return [$layout, $hidden];
    }

    /** Saves this person's own dashboard layout. */
    public function saveLayout(Request $r, Modules $modules)
    {
        $ids = array_keys($this->cards($r->user(), $modules));
        $d = $r->validate([
            'main' => ['present', 'array', 'max:50'], 'main.*' => ['string', \Illuminate\Validation\Rule::in($ids)],
            'side' => ['present', 'array', 'max:50'], 'side.*' => ['string', \Illuminate\Validation\Rule::in($ids)],
            'hidden' => ['present', 'array', 'max:50'], 'hidden.*' => ['string', \Illuminate\Validation\Rule::in($ids)],
        ]);
        // keep the places of cards this person cannot see right now (a plugin that is off, a permission taken away)
        $old = $r->user()->dashboard ?? [];
        $keep = fn (string $k) => array_values(array_diff($old[$k] ?? [], $ids));
        $r->user()->forceFill(['dashboard' => [
            'main' => array_values(array_unique([...$d['main'], ...$keep('main')])),
            'side' => array_values(array_unique([...$d['side'], ...$keep('side')])),
            'hidden' => array_values(array_unique([...$d['hidden'], ...$keep('hidden')])),
        ]])->save();
        return response()->json(['ok' => true]);
    }

    /** Back to the default dashboard. */
    public function resetLayout(Request $r)
    {
        $r->user()->forceFill(['dashboard' => null])->save();
        return redirect('/')->with('ok', __('The dashboard is back to the default layout.'));
    }

    public function settings() { return view('admin.settings', ['general' => setting('general', [])]); }

    public function saveSettings(Request $r)
    {
        $d = $r->validate(['name' => ['required', 'string', 'max:60'], 'website' => ['nullable', 'url:https', 'max:255']], ['website.url' => __('Use a full https:// address.')], ['name' => __('system name')]);
        Setting::put('general', ['name' => $d['name'], 'website' => $d['website'] ?? '']);
        AdminLog::add('Changed settings');
        return back()->with('ok', __('Settings saved.'));
    }

    /** The bell was opened: everything up to now counts as seen. */
    public function notificationsSeen(Request $r)
    {
        $r->user()->forceFill(['notifications_seen_at' => now()])->saveQuietly();
        return response()->noContent();
    }

    public function search(Request $r, Modules $modules)
    {
        $q = trim((string) $r->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';
        $empty = mb_strlen($q) < 2;
        $me = $r->user();
        $groups = [];
        if (! $empty) {
            foreach ($modules->on('search') as $s) {
                if ($me->can($s['can']) && ($rows = collect(($s['find'])($like)))->isNotEmpty()) $groups[] = ['title' => $s['title'], 'icon' => $s['icon'], 'rows' => $rows];
            }
            if ($me->can('users.view') && ($rows = User::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))->take(12)->get())->isNotEmpty()) {
                $groups[] = ['title' => 'Users', 'icon' => null, 'rows' => $rows->map(fn ($u) => ['title' => $u->name, 'sub' => $u->email, 'url' => $me->can('users.manage') ? '/users/'.$u->id : '/users'])];
            }
        }
        return view('admin.search', ['q' => $q, 'groups' => $groups]);
    }
}
