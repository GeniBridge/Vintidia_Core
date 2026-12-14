@extends('admin.layout')
@section('title', __($s->title))
@section('main')
@php $here = "/connections/{$s->plugin}/{$s->key}"; $mode = old('mode', $c->mode); $names = ['live' => __('Live use'), 'test' => __('Test'), 'practice' => __('Practice')]; @endphp
<div class="ix-head"><div><div class="ix-crumb"><a href="/connections">{{ __('Connections') }}</a></div><h1>{{ __($s->title) }}</h1><p>{{ __('Used by the plugin :name.', ['name' => __($m->title)]) }}</p></div>
@if ($s->check && $c->exists)<form method="post" action="{{ $here }}/test">@csrf<button class="btn" type="submit"><x-ti name="refresh" />{{ __('Test the connection') }}</button></form>@endif</div>
@include('admin.errors')
<div class="main-col" style="max-width:880px">
<form data-edit method="post" action="{{ $here }}">@csrf @method('put')<div class="main-col">
    <section class="card"><div class="card-header"><h2 class="card-title">{{ __('Use') }}</h2></div><div class="card-body"><div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="enabled">{{ __('Status') }}</label><select class="form-select" id="enabled" name="enabled"><option value="1" @selected(old('enabled', $c->enabled))>{{ __('On') }}</option><option value="0" @selected(! old('enabled', $c->enabled))>{{ __('Off') }}</option></select></div>
        <div class="col-md-6"><label class="form-label" for="mode">{{ __('Mode') }}</label><select class="form-select" id="mode" name="mode">@foreach ($s->modes() as $x)<option value="{{ $x }}" @selected($mode === $x)>{{ $names[$x] }}</option>@endforeach</select>
            @if (config('core.dev'))<div class="form-hint mt-1">{{ __('Practice uses the answers in the plugin’s practice.json. Nothing is sent to the other system.') }}</div>@endif</div>
    </div></div></section>
    @foreach (array_diff($s->modes(), ['practice']) as $x)@continue(! $s->secrets() && ! $s->urlEditable)
    <section class="card"><div class="card-header"><div><h2 class="card-title mb-0">{{ $x === 'live' ? __('Sign-in details, live') : __('Sign-in details, test') }}</h2><div class="hint">{{ __('Stored encrypted and never shown again. Leave a field empty to keep what is stored.') }}</div></div></div><div class="card-body"><div class="row g-3">
        @if ($s->urlEditable)<div class="col-12"><label class="form-label" for="v-{{ $x }}-url">{{ __('Address') }}</label><input class="form-control" dir="ltr" type="url" id="v-{{ $x }}-url" name="v[{{ $x }}][url]" maxlength="255" placeholder="{{ $c->values($x)['url'] ?? 'https://' }}" autocomplete="off"></div>@endif
        @foreach ($s->secrets() as $k => $label)<div class="col-md-6"><label class="form-label" for="v-{{ $x }}-{{ $k }}">{{ __($label) }}</label><input class="form-control" dir="ltr" type="password" id="v-{{ $x }}-{{ $k }}" name="v[{{ $x }}][{{ $k }}]" maxlength="2000" autocomplete="new-password" placeholder="{{ ! empty($c->values($x)[$k]) ? __('Stored') : '' }}"></div>@endforeach
    </div></div></section>@endforeach
</div><div class="save-bar"><button class="btn btn-primary" type="submit">{{ __('Save') }}</button><a class="btn" href="/connections">{{ __('Back to list') }}</a><span class="dirty" hidden>{{ __('Unsaved changes') }}</span></div></form>

@if ($s->webhook && $c->exists)
<section class="card"><div class="card-header"><div><h2 class="card-title mb-0">{{ __('Messages from the other system') }}</h2><div class="hint">{{ __('Enter this address and secret in the other system (webhook).') }}</div></div></div><div class="card-body">
    <label class="form-label" for="hook">{{ __('Address') }}</label><input class="form-control font-monospace mb-3" dir="ltr" id="hook" readonly value="{{ url("/hooks/{$s->plugin}/{$s->key}") }}" onfocus="this.select()">
    @if (session('secret'))<div class="alert alert-success" role="status"><x-ti name="key" /><div class="flex-fill"><strong>{{ __('Copy this secret now. It is not shown again.') }}</strong><input class="form-control font-monospace mt-2" dir="ltr" readonly value="{{ session('secret') }}" aria-label="{{ __('Secret') }}" onfocus="this.select()"></div></div>@endif
    <form class="d-flex flex-wrap gap-2 align-items-end" method="post" action="{{ $here }}/secret">@csrf<div class="flex-fill" style="min-width:240px"><label class="form-label" for="own">{{ __('New secret') }}</label><input class="form-control" dir="ltr" type="password" id="own" name="own" autocomplete="new-password" placeholder="{{ __('Empty: we make one') }}"></div><button class="btn" type="submit"><x-ti name="key" />{{ __('Change the secret') }}</button></form>
</div></section>
@if (config('core.dev'))@php $events = (array) ($s->practice()['events'] ?? []); $first = old('body') ?? json_encode(reset($events) ?: new stdClass, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); @endphp
<section class="card"><div class="card-header"><div><h2 class="card-title mb-0">{{ __('Send a practice event') }}</h2><div class="hint">{{ __('Developer mode: the event is signed and given to the plugin as if the other system had sent it.') }}</div></div></div><div class="card-body">
    <form method="post" action="{{ $here }}/event">@csrf
        @if (count($events) > 1)<div class="d-flex flex-wrap gap-2 mb-2">@foreach ($events as $name => $e)<button class="btn btn-sm" type="button" onclick="document.getElementById('body').value=this.dataset.e" data-e="{{ json_encode($e, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}">{{ $name }}</button>@endforeach</div>@endif
        <label class="form-label" for="body">{{ __('Content (JSON)') }}</label><textarea class="form-control font-monospace mb-2" dir="ltr" id="body" name="body" rows="6" required>{{ $first }}</textarea><button class="btn btn-primary" type="submit"><x-ti name="send" />{{ __('Send') }}</button></form>
</div></section>@endif
@endif

<section class="card"><div class="card-header"><div><h2 class="card-title mb-0">{{ __('Last calls') }}</h2><div class="hint">{{ __('Kept for 30 days, without their content.') }}</div></div></div>
@if ($calls->isEmpty())<div class="empty-ix"><span class="tile"><x-ti name="arrows-exchange" /></span><strong>{{ __('Nothing sent or received yet') }}</strong></div>
@else<div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ __('Time') }}</th><th>{{ __('Call') }}</th><th>{{ __('Result') }}</th></tr></thead><tbody>@foreach ($calls as $x)
<tr><td class="text-nowrap text-secondary">{{ $x->created_at->diffForHumans() }}</td><td><span class="badge soft">{{ $x->direction === 'in' ? __('In') : __('Out') }}</span> <bdi class="font-monospace small text-break" dir="ltr">{{ $x->method }} {{ $x->path }}</bdi></td><td>@if ($x->status && $x->status < 300)<span class="badge ok" dir="ltr">{{ $x->status }}</span>@else<span class="badge warn" dir="ltr">{{ $x->status ?? '—' }}</span>@endif <small class="text-secondary">{{ $x->error === 'practice' ? __('Practice') : __($x->error) }} <bdi dir="ltr">{{ $x->ms }} ms</bdi></small></td></tr>@endforeach</tbody></table></div>@endif</section>
</div>
@endsection
