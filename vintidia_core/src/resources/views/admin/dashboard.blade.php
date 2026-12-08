@extends('admin.layout')
@section('title', __('Dashboard'))
@section('main')
@php
    $me = auth()->user();
@endphp
<div class="vx-page-head">
    <div><div class="vx-eyebrow">{{ now()->translatedFormat('l, j F Y') }}</div><h1>{{ __('Welcome back, :name', ['name' => $me->name]) }}</h1><p>{{ __('Here is what is happening in :name.', ['name' => setting('general.name', config('app.name'))]) }}</p></div>
    <div class="vx-actions"><button class="btn" type="button" data-customize aria-expanded="false" aria-controls="vx-customize"><x-ti name="layout-dashboard" />{{ __('Customize') }}</button>@can('users.manage')<a class="btn" href="/users/new"><x-ti name="users" />{{ __('Invite user') }}</a>@endcan @foreach ($actions as $a)<a class="btn btn-primary" href="{{ $a['url'] }}"><x-ti :name="$a['icon']" />{{ __($a['label']) }}</a>@endforeach</div>
</div>

<div class="vx-kpis">
    @foreach ([
        ...$pluginKpis,
        [__('Actions'), $kpi['actions'][0], null, trans_choice(':n in the last 7 days|:n in the last 7 days', $kpi['actions'][1], ['n' => $kpi['actions'][1]]), 'history', '/activity', 'activity.view'],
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

<section class="card vx-card vx-customize" id="vx-customize" hidden aria-labelledby="vx-customize-h">
    <div class="vx-card-head"><div><h2 id="vx-customize-h">{{ __('Customize the dashboard') }}</h2><p>{{ __('Drag a card by its bar to move it, or use the arrow keys on the bar. Untick a card to hide it. Only your dashboard changes.') }}</p></div>
        <div class="d-flex gap-2"><form method="post" action="/dashboard/layout">@csrf @method('delete')<button class="btn" type="submit"><x-ti name="refresh" />{{ __('Reset') }}</button></form><button class="btn btn-primary" type="button" data-customize-done><x-ti name="check" />{{ __('Done') }}</button></div></div>
    <fieldset class="vx-pick"><legend class="visually-hidden">{{ __('Cards shown') }}</legend>
        @foreach ($available as $c)<label class="form-check"><input class="form-check-input" type="checkbox" value="{{ $c['id'] }}" data-show-card @checked(! in_array($c['id'], $hidden, true))><span class="form-check-label">{{ __($c['title']) }}</span></label>@endforeach
    </fieldset>
</section>

<div class="vx-grid" data-layout="/dashboard/layout">
    @foreach (['main' => 'div', 'side' => 'aside'] as $col => $tag)
    <{{ $tag }} class="vx-{{ $col }}" data-col="{{ $col }}">
        @foreach ($cards[$col] as $c)
        <div class="vx-slot" data-card="{{ $c['id'] }}">
            <div class="vx-slot-bar"><button class="grip" type="button" aria-label="{{ __('Move :name', ['name' => __($c['title'])]) }}" title="{{ __('Drag, or use the arrow keys') }}"><x-ti name="grip-vertical" /><span>{{ __($c['title']) }}</span></button><button class="btn btn-icon quiet" type="button" data-hide-card aria-label="{{ __('Hide :name', ['name' => __($c['title'])]) }}" title="{{ __('Hide') }}"><x-ti name="eye-off" /></button></div>
            @include($c['view'], $c['data'])
        </div>
        @endforeach
    </{{ $tag }}>
    @endforeach
</div>
@endsection
