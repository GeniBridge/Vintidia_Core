<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Country;
use App\Models\Project;
use App\Models\Role;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Http\Request;

/** Dashboard, settings and search. Every number shown comes from the center's own database. */
class PanelController extends Controller
{
    public function dashboard(Request $r)
    {
        $me = $r->user();
        // activity per day, last 30 days (the page switches between 7, 14 and 30 without reloading)
        $days = [];
        for ($n = 29; $n >= 0; $n--) $days[now()->subDays($n)->toDateString()] = 0;
        if ($me->can('activity.view')) foreach (AdminLog::where('created_at', '>=', now()->subDays(29)->startOfDay())->pluck('created_at') as $d) { $k = $d->toDateString(); if (isset($days[$k])) $days[$k]++; }
        $chart = collect($days)->map(fn ($n, $d) => ['d' => $d, 'label' => \Illuminate\Support\Carbon::parse($d)->translatedFormat('j M'), 'n' => $n])->values();

        $since = now()->subDays(30);
        $default = Country::fallback();
        $co = $default?->company ?? [];
        // setup steps, all read from the database
        $steps = [
            ['Company details', 'Name, registration, email and phone', filled($co['nameEn'] ?? null) && filled($co['email'] ?? null), '/countries/'.$default?->id, 'countries.company'],
            ['Tax and payment methods', 'Default values every country can use', ! empty($default?->taxes) || ! empty($default?->payments), '/countries/'.$default?->id, 'countries.view'],
            ['First country', 'Where Vintidia works', Country::where('is_default', false)->exists(), '/countries/new', 'countries.create'],
            ['First project', 'A product, website or service', Project::exists(), '/projects/new', 'projects.create'],
            ['Invite your team', 'Give each person the roles they need', User::count() > 1, '/users/new', 'users.manage'],
        ];
        $status = Project::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');

        return view('admin.dashboard', [
            'chart' => $chart, 'steps' => $steps, 'done' => collect($steps)->where(2, true)->count(),
            'kpi' => [
                'projects' => [Project::count(), Project::where('created_at', '>=', $since)->count(), (int) ($status['live'] ?? 0)],
                'countries' => [Country::where('is_default', false)->where('is_active', true)->count(), Country::where('is_default', false)->where('created_at', '>=', $since)->count()],
                'users' => [User::where('is_active', true)->count(), User::where('created_at', '>=', $since)->count(), User::count()],
                'roles' => [Role::count(), Role::where('is_super', false)->count()],
            ],
            'status' => collect(Project::STATUS)->map(fn ($label, $k) => ['label' => $label, 'n' => (int) ($status[$k] ?? 0)]),
            'projects' => Project::withCount('countries')->orderByDesc('updated_at')->take(6)->get(),
            'team' => $me->can('users.view') ? User::with('roles')->orderByDesc('last_login_at')->take(5)->get() : collect(),
            'latest' => $me->can('activity.view') ? AdminLog::latest('id')->take(6)->get() : collect(),
        ]);
    }

    public function settings() { return view('admin.settings', ['general' => setting('general', []), 'default' => Country::fallback()]); }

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

    public function search(Request $r)
    {
        $q = trim((string) $r->query('q', ''));
        $like = '%'.addcslashes($q, '%_\\').'%';
        $empty = mb_strlen($q) < 2;
        $me = $r->user();
        return view('admin.search', ['q' => $q,
            'projects' => $empty || ! $me->can('projects.view') ? collect() : Project::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('slug', 'like', $like)->orWhere('url', 'like', $like)->orWhere('division', 'like', $like))->orderBy('sort')->take(12)->get(),
            'countries' => $empty || ! $me->can('countries.view') ? collect() : Country::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('code', 'like', $like))->orderBy('sort')->take(12)->get(),
            'users' => $empty || ! $me->can('users.view') ? collect() : User::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('email', 'like', $like))->take(12)->get()]);
    }
}
