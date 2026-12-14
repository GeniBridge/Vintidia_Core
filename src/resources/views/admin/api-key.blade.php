@extends('admin.layout')
@section('title', __('New API key'))
@section('main')
<div class="ix-head"><div><div class="ix-crumb"><a href="/connections">{{ __('Connections') }}</a></div><h1>{{ __('New API key') }}</h1><p>{{ __('Give each system its own key, so you can remove one without stopping the others.') }}</p></div></div>
@include('admin.errors')
<form method="post" action="/api-keys" style="max-width:880px">@csrf<div class="main-col">
<section class="card"><div class="card-body"><div class="row g-3"><div class="col-md-6"><label class="form-label" for="name">{{ __('Which system will use it?') }}</label><input @class(['form-control', 'is-invalid' => $errors->has('name')]) id="name" name="name" value="{{ old('name') }}" maxlength="80" required></div>
    <div class="col-md-6"><label class="form-label" for="days">{{ __('Works for') }}</label><select class="form-select" id="days" name="days">@foreach (['30' => __('30 days'), '90' => __('90 days'), '365' => __('1 year'), '0' => __('No end date')] as $k => $l)<option value="{{ $k }}" @selected(old('days', '90') === (string) $k)>{{ $l }}</option>@endforeach</select></div></div></div></section>
<section class="card"><div class="card-header"><h2 class="card-title">{{ __('What may it do?') }}</h2></div>@if (! $groups)<div class="empty-ix"><span class="tile"><x-ti name="key" /></span><strong>{{ __('No plugin offers an API yet') }}</strong></div>@else<div class="table-responsive"><table class="table mb-0"><tbody>@foreach ($groups as $row => $perms)<tr><th scope="row" class="fw-medium" style="width:240px">{{ __($row) }}</th><td><div class="d-flex flex-wrap gap-4">@foreach ($perms as $p => $l)<label class="form-check mb-0"><input class="form-check-input" type="checkbox" name="scopes[]" value="{{ $p }}" @checked(in_array($p, (array) old('scopes', [])))><span class="form-check-label">{{ __($l) }}</span></label>@endforeach</div></td></tr>@endforeach</tbody></table></div>@endif</section>
</div><div class="save-bar"><button class="btn btn-primary" type="submit" @disabled(! $groups)>{{ __('Make the key') }}</button><a class="btn" href="/connections">{{ __('Cancel') }}</a></div></form>
@endsection
