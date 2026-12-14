@extends('admin.layout')
@section('title', __('Connections'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Connections') }}</h1><p>{{ __('Other systems that your plugins work with, such as delivery, payment or accounting.') }}</p></div></div>
@include('admin.errors')
@if (session('key'))<div class="alert alert-success" role="status"><x-ti name="key" /><div class="flex-fill"><strong>{{ __('Copy this key now. It is not shown again.') }}</strong><input class="form-control font-monospace mt-2" dir="ltr" readonly value="{{ session('key') }}" aria-label="{{ __('API key') }}" onfocus="this.select()"></div></div>@endif

<section class="card mb-3"><div class="card-header"><h2 class="card-title">{{ __('Plugin connections') }}</h2></div>
@if ($rows->isEmpty())
<div class="empty-ix"><span class="tile"><x-ti name="plug-connected" /></span><strong>{{ __('No connections yet') }}</strong>{{ __('When a plugin that works with another system is installed, its connection appears here.') }}</div>
@else
<div class="table-responsive"><table class="table mb-0 vx-hide-2"><thead><tr><th>{{ __('Connection') }}</th><th>{{ __('Plugin') }}</th><th>{{ __('Status') }}</th><th>{{ __('Last success') }}</th></tr></thead><tbody>
@foreach ($rows as $x)@php [$s, $c] = [$x['s'], $x['c']]; $url = "/connections/{$s->plugin}/{$s->key}"; @endphp
<tr><td><div class="who"><span class="tile"><x-ti name="plug-connected" /></span><span><a href="{{ $url }}"><strong>{{ __($s->title) }}</strong></a><small dir="ltr">{{ parse_url((string) $c->url($s), PHP_URL_HOST) ?: '—' }}</small></span></div></td>
    <td>{{ __($x['m']->title) }}</td>
    <td>@if (! $c->exists)<span class="vx-status"><i style="background:var(--vx-line-2)"></i>{{ __('Not set up') }}</span>@elseif (! $c->enabled)<span class="vx-status"><i style="background:var(--vx-muted)"></i>{{ __('Off') }}</span>@elseif ($c->last_error)<span class="vx-status"><i style="background:var(--vx-amber)"></i>{{ __('Last call failed') }}</span>@else<span class="vx-status"><i style="background:var(--vx-green)"></i>{{ __('On') }}</span>@endif @if ($c->exists && $c->mode !== 'live')<span class="badge warn">{{ $c->mode === 'test' ? __('Test') : __('Practice') }}</span>@endif</td>
    <td class="text-secondary">{{ $c->last_ok_at?->diffForHumans() ?? '—' }}</td></tr>
@endforeach
</tbody></table></div>@endif</section>

<section class="card"><div class="card-header justify-content-between"><div><h2 class="card-title mb-0">{{ __('API keys') }}</h2><div class="hint">{{ __('For another system that reads or changes data here.') }}</div></div><a class="btn btn-primary" href="/api-keys/new"><x-ti name="plus" />{{ __('New key') }}</a></div>
@if ($keys->isEmpty())
<div class="empty-ix"><span class="tile"><x-ti name="key" /></span><strong>{{ __('No API keys') }}</strong>{{ __('Make one key for each system, with only what it needs.') }}</div>
@else
<div class="table-responsive"><table class="table mb-0 vx-hide-2"><thead><tr><th>{{ __('Name') }}</th><th>{{ __('Allowed') }}</th><th>{{ __('Status') }}</th><th>{{ __('Last used') }}</th><th class="w-act"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead><tbody>
@foreach ($keys as $k)
<tr><td><div class="who"><span class="tile"><x-ti name="key" /></span><span><strong>{{ $k->name }}</strong><small dir="ltr">{{ $k->start }}…</small></span></div></td><td dir="ltr" style="text-align:start"><small>{{ implode(', ', $k->scopes) }}</small></td>
    <td>@if ($k->works())<span class="vx-status"><i style="background:var(--vx-green)"></i>{{ $k->expires_at ? __('Until :date', ['date' => $k->expires_at->isoFormat('LL')]) : __('No end date') }}</span>@else<span class="vx-status"><i style="background:var(--vx-muted)"></i>{{ $k->revoked_at ? __('Removed') : __('Expired') }}</span>@endif</td>
    <td class="text-secondary">{{ $k->last_used_at?->diffForHumans() ?? __('Never') }}</td>
    <td class="w-act">@unless ($k->revoked_at)<button class="btn btn-icon quiet del" type="button" data-bs-toggle="modal" data-bs-target="#del" data-url="/api-keys/{{ $k->id }}" data-name="{{ $k->name }}" aria-label="{{ __('Remove') }} {{ $k->name }}" title="{{ __('Remove') }}"><x-ti name="trash" /></button>@endunless</td></tr>
@endforeach
</tbody></table></div>@endif</section>
@endsection
