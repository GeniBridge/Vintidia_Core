@extends('admin.layout')
@section('title', __('Plugins'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Plugins') }}</h1><p>{{ __('Install only what this system needs. Switching a plugin off hides it and keeps its data; uninstalling deletes its data after a backup.') }}</p></div><span class="badge soft">{{ __('Core :v', ['v' => $core]) }}</span></div>
@if ($errors->has('module'))<div class="alert alert-danger" role="alert"><x-ti name="alert-circle" /><div>{{ $errors->first('module') }}</div></div>@endif
@if ($rows->isEmpty())
<div class="card"><div class="empty-ix"><span class="tile"><x-ti name="puzzle" /></span><strong>{{ __('No plugins found') }}</strong>{{ __('Plugins are folders in modules/ with a module.json file.') }}</div></div>
@else
<div class="card"><div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ __('Plugin') }}</th><th>{{ __('Version') }}</th><th>{{ __('Status') }}</th><th class="w-act"><span class="visually-hidden">{{ __('Actions') }}</span></th></tr></thead><tbody>
@foreach ($rows as $x)@php $m = $x['m']; @endphp
<tr>
    <td><div class="who"><span class="tile"><x-ti :name="$m->icon" /></span><span><strong>{{ __($m->title) }}</strong><small>{{ __($m->description) }}@if ($x['requires']) · {{ __('Requires :list', ['list' => implode(', ', $x['requires'])]) }}@endif</small></span></div></td>
    <td class="text-nowrap">@if ($x['have']){{ $x['have'] }}@if ($x['update']) <span class="text-secondary">→ {{ $m->version }}</span>@endif @else<span class="text-secondary">{{ $m->version }}</span>@endif</td>
    <td>@if (! $x['have'])<span class="vx-status"><i style="background:var(--vx-line-2)"></i>{{ __('Not installed') }}</span>@elseif ($x['update'])<span class="vx-status"><i style="background:var(--vx-amber)"></i>{{ __('Update available') }}</span>@elseif ($x['on'])<span class="vx-status"><i style="background:var(--vx-green)"></i>{{ __('On') }}</span>@else<span class="vx-status"><i style="background:var(--vx-muted)"></i>{{ __('Off') }}</span>@endif</td>
    <td class="w-act"><div class="d-flex gap-2 justify-content-end">
        @if (! $x['have'])
            <form method="post" action="/modules/{{ $m->name }}/install">@csrf<button class="btn btn-primary" type="submit"><x-ti name="download" />{{ __('Install') }}</button></form>
        @else
            @if ($x['update'])<form method="post" action="/modules/{{ $m->name }}/update">@csrf<button class="btn" type="submit"><x-ti name="refresh" />{{ __('Update') }}</button></form>@endif
            <form method="post" action="/modules/{{ $m->name }}/{{ $x['on'] ? 'disable' : 'enable' }}">@csrf<button class="btn" type="submit"><x-ti name="power" />{{ $x['on'] ? __('Switch off') : __('Switch on') }}</button></form>
            <button class="btn btn-icon quiet" type="button" data-bs-toggle="modal" data-bs-target="#un-{{ $m->name }}" aria-label="{{ __('Uninstall') }} {{ __($m->title) }}" title="{{ __('Uninstall') }}" @if ($x['neededBy']) disabled @endif><x-ti name="trash" /></button>
        @endif
    </div></td>
</tr>
@endforeach
</tbody></table></div></div>
@foreach ($rows as $x)@continue(! $x['have'])@php $m = $x['m']; @endphp
<div class="modal fade" id="un-{{ $m->name }}" tabindex="-1" aria-labelledby="un-{{ $m->name }}-t" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><form class="modal-content" method="post" action="/modules/{{ $m->name }}">@csrf @method('delete')
    <div class="modal-body py-4"><h3 id="un-{{ $m->name }}-t">{{ __('Uninstall :name?', ['name' => __($m->title)]) }}</h3>
        <p class="text-secondary">{{ __('Its tables and all their data are deleted, and its permissions are removed from every role. A backup of the database is made first.') }}</p>
        <label class="form-label" for="c-{{ $m->name }}">{{ __('Type :name to confirm', ['name' => $m->name]) }}</label>
        <input class="form-control" id="c-{{ $m->name }}" name="confirm" autocomplete="off" required pattern="{{ $m->name }}"></div>
    <div class="modal-footer"><button class="btn" type="button" data-bs-dismiss="modal">{{ __('Cancel') }}</button><button class="btn btn-danger" type="submit">{{ __('Uninstall') }}</button></div>
</form></div></div>
@endforeach
@endif
@endsection
