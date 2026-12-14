@extends('admin.layout')
@section('title', $p['title'] ?? $a->name)
@section('main')
@if (! $p)
<div class="ix-head"><div><h1>{{ $a->name }}</h1></div></div>
<div class="card"><div class="empty-ix"><span class="tile"><x-ti name="code" /></span><strong>{{ __('The plugin is not available') }}</strong>{{ $why }}@if ($a->canManage(auth()->user()))@if ($a->last_error)<p class="mt-3 mb-0"><bdi class="font-monospace small text-break" dir="ltr">{{ $a->last_error }}</bdi></p>@endif<p class="mt-3 mb-0"><a class="btn" href="/plugins/{{ $a->id }}">{{ __('Plugin settings') }}</a></p>@endif</div></div>
@else
<div class="ix-head"><div>@if ($key !== 'home')<div class="ix-crumb"><a href="/apps/{{ $a->handle }}/home">{{ \App\Apps\ConnectedPlugin::text($a->manifest['name'] ?? $a->name, 60) }}</a></div>@endif<h1>{{ $p['title'] }}</h1>@if ($p['text'])<p>{{ $p['text'] }}</p>@endif</div>@if ($p['buttons'])<div class="d-flex flex-wrap gap-2">@include('admin.plugin-buttons', ['items' => $p['buttons']])</div>@endif</div>
@include('admin.errors')
<div class="main-col">
@foreach ($p['blocks'] as $n => $b)
@if ($b['type'] === 'heading')<h2 class="card-title mb-0 mt-2">{{ $b['text'] }}</h2>
@elseif ($b['type'] === 'text')<p class="mb-0" style="white-space:pre-line;max-width:75ch">{{ $b['text'] }}</p>
@elseif ($b['type'] === 'notice')<div class="alert alert-{{ $b['kind'] }} mb-0" role="status"><div>{{ $b['text'] }}</div></div>
@elseif ($b['type'] === 'buttons')<div class="d-flex flex-wrap gap-2">@include('admin.plugin-buttons', ['items' => $b['items']])</div>
@elseif ($b['type'] === 'stats')<div class="row g-3">@foreach ($b['items'] as $x)<div class="col-6 col-lg-3"><div class="card h-100"><div class="card-body"><div class="text-secondary small">{{ $x['label'] }}</div><div class="fs-2 fw-semibold mt-1" style="line-height:1.2"><bdi>{{ $x['value'] }}</bdi></div>@if ($x['note'])<div class="text-secondary small mt-1">{{ $x['note'] }}</div>@endif</div></div></div>@endforeach</div>
@elseif ($b['type'] === 'details')<div class="card"><div class="table-responsive"><table class="table mb-0"><tbody>@foreach ($b['items'] as $x)<tr><th scope="row" class="fw-medium" style="width:220px">{{ $x['label'] }}</th><td style="white-space:pre-line"><bdi>{{ $x['value'] }}</bdi></td></tr>@endforeach</tbody></table></div></div>
@elseif ($b['type'] === 'table')<div class="card">@if (! $b['rows'])<div class="empty-ix"><span class="tile"><x-ti name="inbox" /></span><strong>{{ $b['empty']['title'] }}</strong>{{ $b['empty']['text'] }}</div>
@else<div class="table-responsive"><table class="table mb-0"><thead><tr>@foreach ($b['columns'] as $c)<th>{{ $c['label'] }}</th>@endforeach</tr></thead><tbody>@foreach ($b['rows'] as $r)<tr>@foreach ($r['cells'] as $i => $v)<td>@if ($i === 0 && $r['to'])<a href="{{ $r['to'] }}"><strong><bdi>{{ $v }}</bdi></strong></a>@else<bdi>{{ $v }}</bdi>@endif</td>@endforeach</tr>@endforeach</tbody></table></div>@endif</div>
@elseif ($b['type'] === 'form')<form data-edit method="post" action="/apps/{{ $a->handle }}/{{ $key }}/{{ $b['action'] }}{{ request()->getQueryString() ? '?'.request()->getQueryString() : '' }}" style="max-width:880px">@csrf<div class="main-col"><section class="card"><div class="card-body"><div class="row g-3">
@foreach ($b['fields'] as $f)@php $id = "f$n-{$f['name']}"; $v = old($f['name'], $f['value']); $cls = 'form-control'.($errors->has($f['name']) ? ' is-invalid' : ''); @endphp
@if ($f['kind'] === 'hidden')<input type="hidden" name="{{ $f['name'] }}" value="{{ $f['value'] }}">
@elseif ($f['kind'] === 'checkbox')<div class="col-12"><input type="hidden" name="{{ $f['name'] }}" value=""><label class="form-check mb-0"><input class="form-check-input" type="checkbox" name="{{ $f['name'] }}" value="1" @checked($v)><span class="form-check-label">{{ $f['label'] }}</span></label></div>
@else<div class="{{ $f['kind'] === 'textarea' ? 'col-12' : 'col-md-6' }}"><label class="form-label" for="{{ $id }}">{{ $f['label'] }}</label>
@if ($f['kind'] === 'textarea')<textarea class="{{ $cls }}" id="{{ $id }}" name="{{ $f['name'] }}" rows="4" maxlength="5000" @required($f['required'])>{{ $v }}</textarea>
@elseif ($f['kind'] === 'select')<select class="form-select{{ $errors->has($f['name']) ? ' is-invalid' : '' }}" id="{{ $id }}" name="{{ $f['name'] }}" @required($f['required'])><option value="">{{ __('Choose…') }}</option>@foreach ($f['options'] as $o => $l)<option value="{{ $o }}" @selected((string) $v === (string) $o)>{{ $l }}</option>@endforeach</select>
@else<input class="{{ $cls }}" id="{{ $id }}" name="{{ $f['name'] }}" type="{{ $f['kind'] === 'phone' ? 'tel' : $f['kind'] }}" @if ($f['kind'] === 'number') step="any" @else maxlength="500" @endif value="{{ $v }}" @required($f['required'])>@endif
@error($f['name'])<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @if ($f['help'])<div class="form-hint mt-1">{{ $f['help'] }}</div>@endif</div>@endif
@endforeach</div></div></section></div><div class="save-bar"><button class="btn btn-primary" type="submit">{{ $b['submit'] }}</button><span class="dirty" hidden>{{ __('Unsaved changes') }}</span></div></form>
@endif
@endforeach
</div>
@endif
@endsection
