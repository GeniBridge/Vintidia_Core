@extends('admin.layout')
@section('title', __('Plugin check'))
@section('main')
@php
    $groups = ['Format' => 'File format', 'Safety' => 'Archive safety', 'Files' => 'Files', 'Code' => 'Code safety', 'Virus' => 'Viruses and malware', 'Compatibility' => 'Compatibility'];
    $failed = count(array_filter($report['checks'], fn ($c) => $c['ok'] === false));
    $passed = count(array_filter($report['checks'], fn ($c) => $c['ok'] === true));
    $m = $report['manifest'];
    $later = count(array_filter($report['checks'], fn ($c) => $c['ok'] === 'later'));
    $only ??= false;
@endphp
<div class="ix-head"><div><div class="ix-crumb"><a href="/modules">{{ __('Plugins') }}</a></div><h1>{{ __('Plugin check') }}</h1><p class="text-break" dir="ltr" style="text-align:start">{{ $file }}</p></div></div>

@if ($only)
<div class="alert alert-{{ $report['ok'] ? 'success' : 'warning' }}" role="status"><x-ti name="{{ $report['ok'] ? 'check' : 'alert-circle' }}" /><div><strong>{{ $report['ok'] ? __('Ready to publish.') : trans_choice(':n thing to fix before publishing.|:n things to fix before publishing.', $failed, ['n' => $failed]) }}</strong> {{ __('Nothing was installed or changed.') }}</div></div>
@elseif ($report['ok'])
<div class="alert alert-success" role="status"><x-ti name="check" /><div><strong>{{ __('All :n checks passed.', ['n' => $passed]) }}</strong> {{ $report['action'] === 'update' ? __('The plugin can be updated.') : __('The plugin can be installed.') }}</div></div>
<section class="card mb-3"><div class="card-body d-flex flex-wrap gap-3 align-items-center justify-content-between">
    <div class="who"><span class="tile"><x-ti :name="$m['icon']" /></span><span><strong>{{ $m['title'] }}</strong> <span class="badge soft" dir="ltr">v{{ $m['version'] }}</span><small>{{ $m['description'] }}@if (! empty($m['requires'])) · {{ __('Requires :list', ['list' => implode(', ', array_keys($m['requires']))]) }}@endif</small></span></div>
    <div class="d-flex gap-2">
        <form method="post" action="/plugin-upload/discard">@csrf<input type="hidden" name="token" value="{{ $report['token'] }}"><button class="btn" type="submit">{{ __('Cancel') }}</button></form>
        <form method="post" action="/plugin-upload/install">@csrf<input type="hidden" name="token" value="{{ $report['token'] }}"><button class="btn btn-primary" type="submit"><x-ti name="download" />{{ $report['action'] === 'update' ? __('Update') : __('Install') }}</button></form>
    </div>
</div></section>
@if ($later)<div class="alert alert-warning" role="status"><x-ti name="alert-circle" /><div>{{ __('This is a draft. The points marked “before publishing” must be fixed before it can be installed on a normal system.') }}</div></div>@endif
@else
<div class="alert alert-danger" role="alert"><x-ti name="alert-circle" /><div><strong>{{ trans_choice(':n check failed.|:n checks failed.', $failed, ['n' => $failed]) }}</strong> {{ __('The plugin was not installed and the uploaded file was deleted. Fix the problems below and upload it again.') }}</div></div>
@endif

@foreach ($groups as $g => $title)@php $rows = array_filter($report['checks'], fn ($c) => $c['group'] === $g); @endphp
@continue(! $rows)
<section class="card mb-3"><div class="card-header"><h2 class="card-title">{{ __($title) }}</h2></div>
    <ul class="vx-checks">@foreach ($rows as $c)
        <li @class(['ok' => $c['ok'] === true, 'bad' => $c['ok'] === false, 'skip' => $c['ok'] === null || $c['ok'] === 'later'])><i aria-hidden="true"><x-ti :name="$c['ok'] === true ? 'check' : ($c['ok'] === false ? 'x' : 'minus')" /></i>
            <span class="grow"><strong>{{ __($c['label']) }}</strong><span class="visually-hidden"> — {{ $c['ok'] === true ? __('Passed') : ($c['ok'] === false ? __('Failed') : ($c['ok'] === 'later' ? __('before publishing') : __('Not checked'))) }}</span>@if ($c['ok'] === 'later') <span class="badge warn">{{ __('before publishing') }}</span>@endif @if ($c['detail'] !== '')<small class="text-break" dir="auto">{{ $c['detail'] }}</small>@endif</span></li>
    @endforeach</ul>
</section>
@endforeach
<a class="btn" href="{{ $only ? '/developer' : '/modules' }}">{{ $only ? __('Back to list') : __('Back to plugins') }}</a>
@endsection
