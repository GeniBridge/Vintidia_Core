@extends('admin.base')
@php
    $path = trim(request()->path(), '/'); $here = explode('/', $path)[0] ?? ''; $site = setting('general.website'); $closed = explode(',', (string) request()->cookie('vx_nav'));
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
                <a @class(['nav-link', 'active' => $here === '']) href="/"><x-ti name="home" />{{ __('Dashboard') }}</a>
                @foreach (app(\App\Modules\Modules::class)->menu() as $g)@php $links = array_filter($g['links'], fn ($l) => auth()->user()->can($l['can'])); @endphp
                @continue(! $links)@php $open = in_array('/'.$here, array_column($links, 'url'), true) || ! in_array($g['key'], $closed); @endphp
                <div class="vx-group"><button class="nav-title vx-group-btn" type="button" data-group="{{ $g['key'] }}" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-{{ $g['key'] }}">{{ __($g['label']) }}<x-ti name="chevron-down" /></button>
                <div class="vx-group-list" id="nav-{{ $g['key'] }}" @unless ($open) hidden @endunless>
                @foreach ($links as $l)<a @class(['nav-link', 'active' => '/'.$here === $l['url']]) href="{{ $l['url'] }}"><x-ti :name="$l['icon']" />{{ __($l['label']) }}</a>@endforeach
                </div></div>
                @endforeach
                @canany(['users.view', 'roles.manage', 'activity.view', 'settings.edit', 'modules.manage'])@php $open = in_array($here, ['users', 'roles', 'activity', 'settings', 'modules']) || ! in_array('system', $closed); @endphp
                <div class="vx-group"><button class="nav-title vx-group-btn" type="button" data-group="system" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-system">{{ __('System') }}<x-ti name="chevron-down" /></button>
                <div class="vx-group-list" id="nav-system" @unless ($open) hidden @endunless>
                @can('users.view')<a @class(['nav-link', 'active' => $here === 'users']) href="/users"><x-ti name="users" />{{ __('Users') }}</a>@endcan
                @can('roles.manage')<a @class(['nav-link', 'active' => $here === 'roles']) href="/roles"><x-ti name="shield-lock" />{{ __('Roles & permissions') }}</a>@endcan
                @can('activity.view')<a @class(['nav-link', 'active' => $here === 'activity']) href="/activity"><x-ti name="history" />{{ __('Activity log') }}</a>@endcan
                @can('modules.manage')<a @class(['nav-link', 'active' => $here === 'modules']) href="/modules"><x-ti name="puzzle" />{{ __('Plugins') }}</a>@endcan
                @can('settings.edit')<a @class(['nav-link', 'active' => $here === 'settings']) href="/settings"><x-ti name="settings" />{{ __('Settings') }}</a>@endcan
                </div></div>@endcanany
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
            <div class="dropdown vx-lang"><button class="btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Language') }}: {{ \App\Support\Languages::LIST[app()->getLocale()] }}"><x-ti name="language" /><span class="d-none d-sm-inline">{{ \App\Support\Languages::LIST[app()->getLocale()] }}</span></button>
                <div class="dropdown-menu dropdown-menu-end"><div class="dropdown-header">{{ __('Language') }}</div>@foreach (\App\Support\Languages::LIST as $code => $name)<form method="post" action="/language">@csrf<input type="hidden" name="locale" value="{{ $code }}"><button @class(['dropdown-item gap-2', 'active' => app()->getLocale() === $code]) type="submit" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif><span class="vx-lang-code">{{ strtoupper($code) }}</span>{{ $name }}@if (app()->getLocale() === $code)<x-ti name="check" />@endif</button></form>@endforeach<div class="dropdown-divider"></div><a class="dropdown-item text-secondary small" href="/account">{{ __('Saved as your default language') }}</a></div></div>
            <div class="dropdown"><button class="btn btn-icon border-0 shadow-none p-0" data-bs-toggle="dropdown" aria-label="{{ __('Account') }}"><span class="avatar avatar-ink">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span></button>
                <div class="dropdown-menu dropdown-menu-end"><div class="dropdown-header">{{ auth()->user()->email }}</div><a class="dropdown-item gap-2" href="/account"><x-ti name="user" />{{ __('Your account') }}</a><form method="post" action="/logout">@csrf<button class="dropdown-item gap-2" type="submit"><x-ti name="logout" />{{ __('Sign out') }}</button></form></div></div>
        </div></header>
        <main class="container-xl pb-5" id="main">@yield('main')</main>
    </div>
</div>
<div class="modal fade" id="del" tabindex="-1" aria-labelledby="del-t" aria-hidden="true"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center py-4"><h3 id="del-t">{{ __('Delete this?') }}</h3><p class="text-secondary mb-0"><b data-name></b><br>{{ __('This cannot be undone.') }}</p></div><div class="modal-footer"><button class="btn" type="button" data-bs-dismiss="modal">{{ __('Cancel') }}</button><form method="post" action="">@csrf @method('delete')<button class="btn btn-danger" type="submit">{{ __('Delete') }}</button></form></div></div></div></div>
@endsection
