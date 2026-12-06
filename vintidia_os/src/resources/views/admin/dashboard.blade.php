@extends('admin.layout')
@section('title', __('Dashboard'))
@section('main')
@php
    $me = auth()->user();
    $pct = round($done / count($steps) * 100);
    $statusKey = ['live' => 'live', 'building' => 'building', 'planned' => 'planned', 'paused' => 'paused'];
    $icon = fn ($a) => str_starts_with($a, 'Added') ? 'plus' : (str_starts_with($a, 'Deleted') ? 'trash' : (str_starts_with($a, 'Signed') ? 'user' : (str_starts_with($a, 'Changed') ? 'edit' : 'history')));
@endphp
<div class="vx-page-head">
    <div><div class="vx-eyebrow">{{ now()->translatedFormat('l, j F Y') }}</div><h1>{{ __('Welcome back, :name', ['name' => $me->name]) }}</h1><p>{{ __('Here is what is happening in :name.', ['name' => setting('general.name', __('Vintidia Center'))]) }}</p></div>
    <div class="vx-actions">@can('users.manage')<a class="btn" href="/users/new"><x-ti name="users" />{{ __('Invite user') }}</a>@endcan @can('projects.create')<a class="btn btn-primary" href="/projects/new"><x-ti name="plus" />{{ __('New project') }}</a>@endcan</div>
</div>

<div class="vx-kpis">
    @foreach ([
        [__('Projects'), $kpi['projects'][0], $kpi['projects'][1], __(':n live', ['n' => $kpi['projects'][2]]), 'stack-2', '/projects', 'projects.view'],
        [__('Countries'), $kpi['countries'][0], $kpi['countries'][1], __('Active markets'), 'world', '/countries', 'countries.view'],
        [__('Team members'), $kpi['users'][0], $kpi['users'][1], trans_choice(':n account in total|:n accounts in total', $kpi['users'][2], ['n' => $kpi['users'][2]]), 'users', '/users', 'users.view'],
        [__('Roles'), $kpi['roles'][0], null, trans_choice(':n role besides Super admin|:n roles besides Super admin', $kpi['roles'][1], ['n' => $kpi['roles'][1]]), 'shield-lock', '/roles', 'roles.manage'],
    ] as [$label, $value, $new, $note, $ic, $url, $perm])
    @continue(! $me->can($perm))
    <a class="vx-kpi" href="{{ $url }}">
        <div class="vx-kpi-top"><span>{{ $label }}</span><i><x-ti :name="$ic" /></i></div>
        <b>{{ number_format($value) }}</b>
        <div class="vx-kpi-foot">@if ($new !== null)<span @class(['vx-delta', 'up' => $new > 0])>{{ $new > 0 ? '+'.$new : '0' }} <em>{{ __('last 30 days') }}</em></span>@endif<small>{{ $note }}</small></div>
    </a>
    @endforeach
</div>

<div class="vx-grid">
    <div class="vx-main">
        @can('activity.view')
        <section class="card vx-card">
            <div class="vx-card-head">
                <div><h2>{{ __('Activity') }}</h2><p>{{ __('Changes made in the center per day') }}</p></div>
                <div class="vx-seg" role="group" aria-label="{{ __('Period') }}">@foreach ([7, 14, 30] as $n)<button type="button" data-range="{{ $n }}" @class(['on' => $n === 14]) aria-pressed="{{ $n === 14 ? 'true' : 'false' }}">{{ __(':n days', ['n' => $n]) }}</button>@endforeach</div>
            </div>
            <div class="vx-chart-sum"><b data-total>0</b><span data-total-label>{{ __('actions in the last :d days', ['d' => 14]) }}</span></div>
            <div class="vx-chart" data-chart='@json($chart)' data-range="14"><div class="vx-chart-plot" role="img" aria-label="{{ __('Actions per day') }}"></div><div class="vx-tip" role="status" hidden></div></div>
            <table class="visually-hidden"><caption>{{ __('Actions per day, last 30 days') }}</caption><thead><tr><th>{{ __('Day') }}</th><th>{{ __('Actions') }}</th></tr></thead><tbody>@foreach ($chart as $c)<tr><td>{{ $c['label'] }}</td><td>{{ $c['n'] }}</td></tr>@endforeach</tbody></table>
        </section>
        @endcan

        @can('projects.view')
        <section class="card vx-card">
            <div class="vx-card-head"><div><h2>{{ __('Projects') }}</h2><p>{{ __('Recently updated') }}</p></div><a class="vx-link" href="/projects">{{ __('View all') }}</a></div>
            @if ($projects->isEmpty())
                <div class="vx-empty"><span><x-ti name="stack-2" /></span><strong>{{ __('No projects yet') }}</strong><p>{{ __('Each project can have its own countries, tax, payment methods and company details.') }}</p>@can('projects.create')<a class="btn btn-primary" href="/projects/new"><x-ti name="plus" />{{ __('New project') }}</a>@endcan</div>
            @else
                <div class="table-responsive"><table class="table vx-table mb-0"><thead><tr><th>{{ __('Project') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Countries') }}</th><th class="text-end">{{ __('Updated') }}</th></tr></thead><tbody>
                @foreach ($projects as $p)<tr><td><a class="vx-row-title" href="/projects/{{ $p->id }}"><span class="vx-mono">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span><span><strong>{{ $p->name }}</strong><small>{{ $p->url ? preg_replace('#^https?://#', '', $p->url) : ($p->division ?: '—') }}</small></span></a></td><td><span class="vx-status s-{{ $statusKey[$p->status] ?? 'planned' }}"><i></i>{{ __(\App\Models\Project::STATUS[$p->status] ?? $p->status) }}</span></td><td class="text-end vx-num-cell">{{ $p->countries_count }}</td><td class="text-end text-secondary">{{ $p->updated_at->diffForHumans(short: true) }}</td></tr>@endforeach
                </tbody></table></div>
            @endif
        </section>
        @endcan
    </div>

    <aside class="vx-side">
        <section class="card vx-card">
            <div class="vx-card-head"><div><h2>{{ __('Get set up') }}</h2><p>{{ __(':done of :total steps complete', ['done' => $done, 'total' => count($steps)]) }}</p></div><div class="vx-ring" style="--p:{{ $pct }}" role="img" aria-label="{{ __(':p% complete', ['p' => $pct]) }}"><span>{{ $pct }}%</span></div></div>
            <ol class="vx-steps">@foreach ($steps as [$t, $d, $ok, $url, $perm])
                <li @class(['done' => $ok])>@if (! $ok && $me->can($perm))<a href="{{ $url }}">@else<div>@endif<i aria-hidden="true">@if ($ok)<x-ti name="check" />@endif</i><span><strong>{{ __($t) }}</strong><small>{{ $ok ? __('Done') : __($d) }}</small></span>@if (! $ok && $me->can($perm))</a>@else</div>@endif</li>
            @endforeach</ol>
        </section>

        @can('projects.view')
        <section class="card vx-card">
            <div class="vx-card-head"><div><h2>{{ __('Portfolio') }}</h2><p>{{ __('Projects by status') }}</p></div></div>
            @php $total = $status->sum('n'); @endphp
            <div class="vx-stack" role="img" aria-label="{{ __('Projects by status') }}">@if ($total)@foreach ($status as $k => $s)@if ($s['n'])<i class="s-{{ $k }}" style="flex:{{ $s['n'] }}" title="{{ __($s['label']) }}: {{ $s['n'] }}"></i>@endif @endforeach @else<i class="s-empty" style="flex:1"></i>@endif</div>
            <ul class="vx-legend">@foreach ($status as $k => $s)<li><i class="s-{{ $k }}"></i><span>{{ __($s['label']) }}</span><b>{{ $s['n'] }}</b></li>@endforeach</ul>
        </section>
        @endcan

        @can('users.view')
        <section class="card vx-card">
            <div class="vx-card-head"><div><h2>{{ __('Team') }}</h2><p>{{ __('Last signed in first') }}</p></div><a class="vx-link" href="/users">{{ __('View all') }}</a></div>
            <ul class="vx-people">@foreach ($team as $u)<li><span class="vx-avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span><span class="grow"><strong>{{ $u->name }}</strong><small>{{ $u->roles->pluck('name')->map(fn ($n) => __($n))->join(', ') ?: __('No role') }}</small></span><time>{{ $u->last_login_at ? $u->last_login_at->diffForHumans(short: true) : __('Never') }}</time></li>@endforeach</ul>
        </section>
        @endcan

        @can('activity.view')
        <section class="card vx-card">
            <div class="vx-card-head"><div><h2>{{ __('Recent activity') }}</h2></div><a class="vx-link" href="/activity">{{ __('View all') }}</a></div>
            @if ($latest->isEmpty())<div class="vx-empty sm"><strong>{{ __('Nothing yet') }}</strong></div>
            @else<ul class="vx-feed">@foreach ($latest as $l)<li><i><x-ti :name="$icon($l->action)" /></i><span class="grow"><strong>{{ __($l->action) }}</strong>@if ($l->target)<span class="t">{{ $l->target }}</span>@endif<small>{{ $l->user_name ?: __('System') }} · <time datetime="{{ $l->created_at->toIso8601String() }}">{{ $l->created_at->diffForHumans() }}</time></small></span></li>@endforeach</ul>@endif
        </section>
        @endcan
    </aside>
</div>
@endsection
