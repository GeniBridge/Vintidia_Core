@extends('admin.layout')
@section('title', __('Developer'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Developer') }}</h1><p>{{ __('Tools for writing and testing plugins. Turn Developer mode off on any system with real customers.') }}</p></div><a class="btn" href="/modules"><x-ti name="upload" />{{ __('Upload a plugin') }}</a></div>
@include('admin.errors')
<section class="card mb-3"><div class="card-header"><div><h2 class="card-title mb-0">{{ __('Plugins') }}</h2>@if ($folder)<div class="hint" dir="ltr" style="text-align:start">{{ $folder }}</div>@endif</div></div><div class="table-responsive"><table class="table mb-0"><tbody>
@foreach ($rows as $x)@php $m = $x['m']; @endphp
<tr><td><div class="who"><span class="tile"><x-ti :name="$m->icon" /></span><span><strong>{{ __($m->title) }}</strong> <span class="badge soft" dir="ltr">{{ $m->version }}</span><small>{{ __($x['from']) }} · {{ $x['have'] === null ? __('Not installed') : ($x['on'] ? __('On') : __('Off')) }}</small></span></div></td>
<td class="w-act"><div class="d-flex flex-wrap flex-lg-nowrap text-nowrap gap-2 justify-content-end"><a class="btn" href="/developer/{{ $m->name }}/check"><x-ti name="check" />{{ __('Run all checks') }}</a>
@if ($x['have'] !== null)<form method="post" action="/developer/{{ $m->name }}/reload">@csrf<button class="btn" type="submit" title="{{ __('Runs new database changes without a new version number') }}"><x-ti name="refresh" />{{ __('Apply changes') }}</button></form>
<button class="btn" type="button" data-bs-toggle="modal" data-bs-target="#again-{{ $m->name }}"><x-ti name="history" />{{ __('Start again') }}</button>
@else<form method="post" action="/modules/{{ $m->name }}/install">@csrf<button class="btn btn-primary" type="submit"><x-ti name="download" />{{ __('Install') }}</button></form>@endif</div></td></tr>
@endforeach</tbody></table></div></section>
@foreach ($rows as $x)@continue($x['have'] === null)@php $m = $x['m']; @endphp
<div class="modal fade" id="again-{{ $m->name }}" tabindex="-1" aria-labelledby="again-{{ $m->name }}-t" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" action="/developer/{{ $m->name }}/again">@csrf<div class="modal-body py-4"><h3 id="again-{{ $m->name }}-t">{{ __('Start :name again?', ['name' => __($m->title)]) }}</h3><p class="text-secondary mb-0">{{ __('All its data is deleted and it is installed again with empty tables. A backup is made first. Its connection settings are kept.') }}</p></div><div class="modal-footer"><button class="btn" type="button" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-danger" type="submit">{{ __('Delete data and start again') }}</button></div></form></div></div>
@endforeach
<section class="card"><div class="card-header justify-content-between"><h2 class="card-title mb-0">{{ __('Last errors') }}</h2>@if ($errors_)<form method="post" action="/developer/errors/clear">@csrf<button class="btn btn-sm" type="submit">{{ __('Clear') }}</button></form>@endif</div>
@if (! $errors_)<div class="empty-ix"><span class="tile"><x-ti name="check" /></span><strong>{{ __('No errors') }}</strong>{{ __('When a plugin fails, the message, file and line appear here.') }}</div>
@else<div class="table-responsive"><table class="table mb-0"><tbody>@foreach ($errors_ as $e)<tr><td dir="ltr" style="text-align:start"><strong class="text-break">{{ $e['type'] }}: {{ $e['text'] }}</strong><small class="d-block text-secondary text-break font-monospace">{{ $e['file'] }} · {{ $e['url'] }}</small><small class="text-secondary" dir="auto">{{ \Illuminate\Support\Carbon::createFromTimestamp($e['at'])->diffForHumans() }}</small></td></tr>@endforeach</tbody></table></div>@endif</section>
@endsection
