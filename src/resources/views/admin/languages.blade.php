@extends('admin.layout')
@section('title', __('Languages'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Languages') }}</h1><p>{{ __('Add a language for the people who use this system. Texts that are not translated yet are shown in English.') }}</p><p class="mb-0">{{ __('Only languages that are on are offered in the language menu. The default language is always on: it is used before sign-in, for new users and for anyone whose language is switched off.') }}</p></div></div>
@include('admin.errors')

<section class="card mb-3"><div class="card-body"><form class="d-flex flex-wrap gap-2 align-items-end" method="post" action="/languages">@csrf
    <div style="min-width:260px;flex:1 1 260px;max-width:420px"><label class="form-label" for="code">{{ __('Add a language') }}</label>
        <select class="form-select" id="code" name="code" required><option value="">{{ __('Choose…') }}</option>@foreach ($choices as $c => [$native, $english])<option value="{{ $c }}">{{ $native }} — {{ __($english) }}</option>@endforeach</select></div>
    <button class="btn btn-primary" type="submit"><x-ti name="plus" />{{ __('Add') }}</button>
</form></div></section>

<div class="card"><div class="table-responsive"><table class="table mb-0 vx-hide-2"><thead><tr><th>{{ __('Language') }}</th><th>{{ __('Translated') }}</th><th>{{ __('Status') }}</th><th class="w-act"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead><tbody>
@foreach ($rows as $x)@php $c = $x['code']; $name = \App\Support\Languages::name($c); @endphp
<tr>
    <td><div class="who"><span class="tile fw-bold">{{ strtoupper($c) }}</span><span>@if ($x['builtin'])<strong lang="{{ $c }}">{{ $name }}</strong>@else<a href="/languages/{{ $c }}" lang="{{ $c }}">{{ $name }}</a>@endif<small>{{ __(\App\Support\Languages::englishName($c)) }}</small></span></div></td>
    <td style="min-width:200px">@if ($x['builtin'])<span class="text-secondary">{{ $c === 'en' ? __('Original texts') : __('Comes with the system') }}</span>@else<div class="progress progress-sm mb-1" role="progressbar" aria-label="{{ __('Translated') }}" aria-valuenow="{{ $x['pct'] }}" aria-valuemin="0" aria-valuemax="100"><div class="progress-bar" style="width:{{ $x['pct'] }}%"></div></div><small class="text-secondary">{{ __(':n of :total texts (:p%)', ['n' => $x['n'], 'total' => $x['total'], 'p' => $x['pct']]) }}</small>@endif</td>
    <td><div class="d-flex flex-wrap gap-2 align-items-center">@if ($x['on'])<span class="vx-status"><i style="background:var(--vx-green)"></i>{{ __('On') }}</span>@else<span class="vx-status"><i style="background:var(--vx-muted)"></i>{{ __('Off') }}</span>@endif @if ($x['default'])<span class="badge ok">{{ __('Default') }}</span>@endif</div></td>
    <td class="w-act"><div class="d-flex gap-2 justify-content-end">
        @unless ($x['default'])<form method="post" action="/languages/{{ $c }}/default">@csrf @method('put')<button class="btn" type="submit" title="{{ __('Used before sign-in, for new users and for anyone whose language is switched off') }}"><x-ti name="check" />{{ __('Make default') }}</button></form>
        <form method="post" action="/languages/{{ $c }}">@csrf @method('put')<input type="hidden" name="on" value="{{ $x['on'] ? 0 : 1 }}"><button class="btn" type="submit"><x-ti name="power" />{{ $x['on'] ? __('Switch off') : __('Switch on') }}</button></form>@endunless
        @unless ($x['builtin'])<a class="btn" href="/languages/{{ $c }}"><x-ti name="edit" />{{ __('Translate') }}</a>
        @unless ($x['default'])<button class="btn btn-icon quiet del" type="button" data-bs-toggle="modal" data-bs-target="#del" data-url="/languages/{{ $c }}" data-name="{{ $name }}" aria-label="{{ __('Remove') }} {{ $name }}" title="{{ __('Remove') }}"><x-ti name="trash" /></button>@endunless @endunless
    </div></td>
</tr>
@endforeach
</tbody></table></div></div>
@endsection
