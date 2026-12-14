@extends('admin.layout')
@section('title', __('Connected plugins'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Connected plugins') }}</h1><p>{{ __('Plugins that run on their developer’s computer or server. Their code never enters this system, and they see only what you approve.') }}</p></div></div>
@include('admin.errors')
<section class="card mb-3"><div class="card-body"><form class="d-flex flex-wrap gap-2 align-items-end" method="post" action="/plugins">@csrf<div style="flex:1 1 260px;max-width:420px"><label class="form-label" for="name">{{ __('Name of the new plugin') }}</label><input class="form-control" id="name" name="name" maxlength="60" value="{{ old('name') }}" required></div><button class="btn btn-primary" type="submit"><x-ti name="plus" />{{ __('Add plugin') }}</button></form></div></section>
<div class="card">@if ($rows->isEmpty())<div class="empty-ix"><span class="tile"><x-ti name="code" /></span><strong>{{ __('No connected plugins yet') }}</strong>{{ __('Give your plugin a name. You then get the three lines that connect it.') }}</div>
@else<div class="table-responsive"><table class="table mb-0 vx-hide-2"><thead><tr><th>{{ __('Plugin') }}</th><th>{{ __('Status') }}</th><th>{{ __('Permissions') }}</th><th>{{ __('Review') }}</th></tr></thead><tbody>@foreach ($rows as $a)
<tr><td><div class="who"><span class="tile"><x-ti name="code" /></span><span><a href="/plugins/{{ $a->id }}"><strong>{{ $a->name }}</strong></a><small>{{ $a->description ?: $a->handle }}</small></span></div></td>
<td>@include('admin.plugin-status')</td><td>@if ($a->waiting())<span class="badge warn">{{ __('Waiting for approval') }}</span>@else<span class="text-secondary">{{ count($a->allowed()) ?: '—' }}</span>@endif</td><td>@include('admin.plugin-review')</td></tr>@endforeach</tbody></table></div>@endif</div>
@endsection
