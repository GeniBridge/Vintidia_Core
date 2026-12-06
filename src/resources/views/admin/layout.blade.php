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
            <a class="ix-brand vx-brand" href="/">@include(app()->getLocale() === 'ar' ? 'admin.logo-ar' : 'admin.logo')<span class="vx-brand-tag"><i></i>{{ __('Smart tech for everything') }}</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#side" aria-controls="side" aria-expanded="false" aria-label="{{ __('Menu') }}"><x-ti name="menu-2" /></button>
            <div class="collapse navbar-collapse" id="side"><nav class="navbar-nav" aria-label="{{ __('Main') }}">
                <a @class(['nav-link', 'active' => $here === '']) href="/"><x-ti name="home" />{{ __('Dashboard') }}</a>
                @canany(['projects.view', 'countries.view'])@php $open = in_array($here, ['projects', 'countries']) || ! in_array('company', $closed); @endphp
                <div class="vx-group"><button class="nav-title vx-group-btn" type="button" data-group="company" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-company">{{ __('Company') }}<x-ti name="chevron-down" /></button>
                <div class="vx-group-list" id="nav-company" @unless ($open) hidden @endunless>
                @can('projects.view')<a @class(['nav-link', 'active' => $here === 'projects']) href="/projects"><x-ti name="stack-2" />{{ __('Projects') }}</a>@endcan
                @can('countries.view')<a @class(['nav-link', 'active' => $here === 'countries']) href="/countries"><x-ti name="world" />{{ __('Countries') }}</a>@endcan
                </div></div>@endcanany
                @canany(['users.view', 'roles.manage', 'activity.view', 'settings.edit'])@php $open = in_array($here, ['users', 'roles', 'activity', 'settings']) || ! in_array('system', $closed); @endphp
                <div class="vx-group"><button class="nav-title vx-group-btn" type="button" data-group="system" aria-expanded="{{ $open ? 'true' : 'false' }}" aria-controls="nav-system">{{ __('System') }}<x-ti name="chevron-down" /></button>
                <div class="vx-group-list" id="nav-system" @unless ($open) hidden @endunless>
                @can('users.view')<a @class(['nav-link', 'active' => $here === 'users']) href="/users"><x-ti name="users" />{{ __('Users') }}</a>@endcan
                @can('roles.manage')<a @class(['nav-link', 'active' => $here === 'roles']) href="/roles"><x-ti name="shield-lock" />{{ __('Roles & permissions') }}</a>@endcan
                @can('activity.view')<a @class(['nav-link', 'active' => $here === 'activity']) href="/activity"><x-ti name="history" />{{ __('Activity log') }}</a>@endcan
                @can('settings.edit')<a @class(['nav-link', 'active' => $here === 'settings']) href="/settings"><x-ti name="settings" />{{ __('Settings') }}</a>@endcan
                </div></div>@endcanany
            </nav>
            <div class="vx-me"><span class="vx-avatar">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span><span class="grow"><strong>{{ auth()->user()->name }}</strong><small>{{ __(auth()->user()->roles->pluck('name')->first() ?? 'No role') }}</small></span><form method="post" action="/logout">@csrf<button class="btn btn-icon quiet" type="submit" aria-label="{{ __('Sign out') }}" title="{{ __('Sign out') }}"><x-ti name="logout" /></button></form></div>
            </div>
        </div>
    </aside>
    <div class="page-wrapper">
        <header class="ix-top"><div class="container-xl">
            <form class="ix-find" action="/search" role="search"><x-ti name="search" /><input class="form-control" id="find" name="q" type="search" value="{{ $here === 'search' ? request('q') : '' }}" placeholder="{{ __('Search projects, countries, people') }}" aria-label="{{ __('Search everything') }}" maxlength="80"><kbd class="d-none d-md-inline">Ctrl K</kbd></form>
            @if ($site)<a class="btn ms-auto" href="{{ $site }}" target="_blank" rel="noopener" aria-label="{{ __('Open the website') }}"><x-ti name="external-link" /><span class="d-none d-md-inline">{{ preg_replace('#^https?://#', '', $site) }}</span></a>@else<span class="ms-auto"></span>@endif
            <div class="dropdown vx-lang"><button class="btn" type="button" data-bs-toggle="dropdown" aria-expanded="false" aria-label="{{ __('Language') }}: {{ \App\Support\Markets::LANGS[app()->getLocale()] }}"><x-ti name="language" /><span class="d-none d-sm-inline">{{ \App\Support\Markets::LANGS[app()->getLocale()] }}</span></button>
                <div class="dropdown-menu dropdown-menu-end"><div class="dropdown-header">{{ __('Language') }}</div>@foreach (\App\Support\Markets::LANGS as $code => $name)<form method="post" action="/language">@csrf<input type="hidden" name="locale" value="{{ $code }}"><button @class(['dropdown-item gap-2', 'active' => app()->getLocale() === $code]) type="submit" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif><span class="vx-lang-code">{{ strtoupper($code) }}</span>{{ $name }}@if (app()->getLocale() === $code)<x-ti name="check" />@endif</button></form>@endforeach<div class="dropdown-divider"></div><a class="dropdown-item text-secondary small" href="/account">{{ __('Saved as your default language') }}</a></div></div>
            <div class="dropdown"><button class="btn btn-icon border-0 shadow-none p-0" data-bs-toggle="dropdown" aria-label="{{ __('Account') }}"><span class="avatar avatar-ink">{{ mb_strtoupper(mb_substr(auth()->user()->name, 0, 1)) }}</span></button>
                <div class="dropdown-menu dropdown-menu-end"><div class="dropdown-header">{{ auth()->user()->email }}</div><a class="dropdown-item gap-2" href="/account"><x-ti name="user" />{{ __('Your account') }}</a><form method="post" action="/logout">@csrf<button class="dropdown-item gap-2" type="submit"><x-ti name="logout" />{{ __('Sign out') }}</button></form></div></div>
        </div></header>
        <main class="container-xl pb-5" id="main">@yield('main')</main>
    </div>
</div>
<div class="modal fade" id="del" tabindex="-1" aria-labelledby="del-t" aria-hidden="true"><div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content"><div class="modal-body text-center py-4"><h3 id="del-t">{{ __('Delete this?') }}</h3><p class="text-secondary mb-0"><b data-name></b><br>{{ __('This cannot be undone.') }}</p></div><div class="modal-footer"><button class="btn" type="button" data-bs-dismiss="modal">{{ __('Cancel') }}</button><form method="post" action="">@csrf @method('delete')<button class="btn btn-danger" type="submit">{{ __('Delete') }}</button></form></div></div></div></div>
@endsection
