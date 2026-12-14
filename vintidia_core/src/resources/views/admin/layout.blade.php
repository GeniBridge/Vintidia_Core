@extends('admin.base')
@php
    $path = trim(request()->path(), '/'); $here = explode('/', $path)[0] ?? ''; $site = setting('general.website');
    $link = fn ($k, $icon, $label) => ['k' => $k, 'icon' => $icon, 'label' => $label];
@endphp
@section('body')
<a class="visually-hidden-focusable" href="#main">{{ __('Skip to content') }}</a>
<div class="page">
    <aside class="navbar navbar-vertical navbar-expand-lg ix-side">
        <div class="container-fluid">
            <a class="ix-brand vx-brand" href="/">@include('brand.logo')@if (config('brand.tagline'))<span class="vx-brand-tag"><i></i>{{ __(config('brand.tagline')) }}</span>@endif</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#side" aria-controls="side" aria-expanded="false" aria-label="{{ __('Menu') }}"><x-ti name="menu-2" /></button>
            <div class="collapse navbar-collapse" id="side"><nav class="navbar-nav" aria-label="{{ __('Main') }}">
                <a @class(['nav-link', 'active' => $here === '']) href="/" @if ($here === '') aria-current="page" @endif><x-ti name="home" />{{ __('Dashboard') }}</a>
                @php
                    $nav = app(\App\Modules\Modules::class)->menu(auth()->user(), $path);
                    // one menu open at a time: only the one holding this page (none on the dashboard)
                    $openGroup = collect($nav['top'])->first(fn ($it) => $it['type'] !== 'link' && $it['active']);
                    $openGroup = $openGroup ? ($openGroup['id'] ?? 'sub-'.$openGroup['key'])
                        : (collect($nav['groups'])->first(fn ($g) => in_array(true, array_column($g['items'], 'active'), true))['key'] ?? '');
                @endphp
                @foreach ($nav['top'] as $it)@include('admin.nav-item', ['it' => $it, 'openGroup' => $openGroup])@endforeach
                @foreach ($nav['groups'] as $g)@include('admin.nav-item', ['it' => ['type' => 'sub', 'key' => $g['key'], 'id' => $g['key'], 'label' => $g['label'], 'icon' => $g['icon'], 'active' => in_array(true, array_column($g['items'], 'active'), true), 'links' => $g['items']], 'openGroup' => $openGroup])@endforeach
            </nav>
            <div class="vx-me"><span class="vx-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="grow"><strong>{{ auth()->user()->name }}</strong><small>{{ __(auth()->user()->roles->pluck('name')->first() ?? 'No role') }}</small></span><form method="post" action="/logout">@csrf<button class="btn btn-icon quiet" type="submit" aria-label="{{ __('Sign out') }}" title="{{ __('Sign out') }}"><x-ti name="logout" /></button></form></div>
            </div>
        </div>
    </aside>
    @php
    $me = auth()->user();
    $feed = $me->can('activity.view') ? \App\Models\AdminLog::where(fn ($w) => $w->whereNull('user_id')->orWhere('user_id', '!=', $me->id))->latest('id')->take(8)->get() : collect();
    $unseen = $feed->filter(fn ($l) => ! $me->notifications_seen_at || $l->created_at->gt($me->notifications_seen_at))->count();
    $bellIcon = fn ($a) => str_starts_with($a, 'Added') ? 'plus' : (str_starts_with($a, 'Deleted') || str_starts_with($a, 'Removed') ? 'trash' : (str_starts_with($a, 'Signed') ? 'user' : (str_starts_with($a, 'Changed') ? 'edit' : 'history')));
@endphp
<div class="page-wrapper">
        <header class="ix-top"><div class="container-xl">
            <form class="ix-find" action="/search" role="search"><x-ti name="search" /><input class="form-control" id="find" name="q" type="search" value="{{ $here === 'search' ? request('q') : '' }}" placeholder="{{ __('Search everything') }}" aria-label="{{ __('Search everything') }}" maxlength="80"><kbd class="d-none d-md-inline">Ctrl K</kbd></form>
            <span class="ms-auto"></span>
            @if ($site)<a class="btn btn-icon vx-hbtn" href="{{ $site }}" target="_blank" rel="noopener" aria-label="{{ __('Open the website') }}: {{ preg_replace('#^https?://#', '', $site) }}" title="{{ preg_replace('#^https?://#', '', $site) }}"><x-ti name="world" /></a>@endif
            <div class="dropdown vx-notify" @if ($unseen) data-unseen @endif><button class="btn btn-icon vx-hbtn" type="button" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="{{ __('Notifications') }}{{ $unseen ? ' ('.$unseen.')' : '' }}" title="{{ __('Notifications') }}"><x-ti name="bell" />@if ($unseen)<span class="vx-dot" aria-hidden="true"></span>@endif</button>
                <div class="dropdown-menu dropdown-menu-end vx-notify-menu"><div class="vx-notify-head"><strong>{{ __('Notifications') }}</strong>@if ($unseen)<span class="badge ok">{{ __(':n new', ['n' => $unseen]) }}</span>@endif</div>
                    @if ($feed->isEmpty())<div class="vx-notify-empty"><span><x-ti name="bell" /></span><strong>{{ __('No notifications yet') }}</strong><small>{{ __('Changes by your team appear here.') }}</small></div>
                    @else<ul class="vx-notify-list">@foreach ($feed as $l)<li @class(['new' => ! $me->notifications_seen_at || $l->created_at->gt($me->notifications_seen_at)])><i><x-ti :name="$bellIcon($l->action)" /></i><span class="grow"><strong>{{ __($l->action) }}</strong>@if ($l->target)<span class="t">{{ $l->target }}</span>@endif<small>{{ $l->user_name ?: __('System') }} · <time datetime="{{ $l->created_at->toIso8601String() }}">{{ $l->created_at->diffForHumans() }}</time></small></span></li>@endforeach</ul>
                    <a class="vx-notify-all" href="/activity">{{ __('View all activity') }}</a>@endif
                </div></div>
            <div class="dropdown vx-lang"><button class="btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Language') }}: {{ \App\Support\Languages::all()[app()->getLocale()] }}"><x-ti name="language" /><span class="d-none d-sm-inline">{{ \App\Support\Languages::all()[app()->getLocale()] }}</span></button>
                <div class="dropdown-menu dropdown-menu-end vx-lang-menu"><div class="dropdown-header">{{ __('Language') }}</div>@foreach (\App\Support\Languages::all() as $code => $name)<form method="post" action="/language">@csrf<input type="hidden" name="locale" value="{{ $code }}"><button @class(['dropdown-item gap-2', 'active' => app()->getLocale() === $code]) type="submit" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif><span class="vx-lang-code" dir="ltr">{{ strtoupper($code) }}</span><span class="vx-lang-name">{{ $name }}</span>@if (app()->getLocale() === $code)<x-ti name="check" />@endif</button></form>@endforeach<div class="dropdown-divider"></div><a class="dropdown-item text-secondary small" href="/account">{{ __('Saved as your default language') }}</a></div></div>
            <div class="dropdown"><button class="btn btn-icon border-0 shadow-none p-0" data-bs-toggle="dropdown" aria-label="{{ __('Account') }}"><span class="avatar avatar-ink">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span></button>
                <div class="dropdown-menu dropdown-menu-end"><div class="dropdown-header">{{ auth()->user()->email }}</div><a class="dropdown-item gap-2" href="/account"><x-ti name="user" />{{ __('Your account') }}</a><form method="post" action="/logout">@csrf<button class="dropdown-item gap-2" type="submit"><x-ti name="logout" />{{ __('Sign out') }}</button></form></div></div>
        </div></header>
        @if (config('core.dev'))<div class="vx-dev" role="note"><x-ti name="code" />{{ __('Developer mode is on. Do not enter real customer data here.') }}</div>@endif
        <main class="container-xl pb-5" id="main">@yield('main')</main>
    </div>
</div>
<div class="modal fade" id="del" tabindex="-1" aria-labelledby="del-t" aria-hidden="true"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center py-4"><h3 id="del-t">{{ __('Delete this?') }}</h3><p class="text-secondary mb-0"><b data-name></b><br>{{ __('This cannot be undone.') }}</p></div><div class="modal-footer"><button class="btn" type="button" data-bs-dismiss="modal">{{ __('Cancel') }}</button><form method="post" action="">@csrf @method('delete')<button class="btn btn-danger" type="submit">{{ __('Delete') }}</button></form></div></div></div></div>
@endsection
