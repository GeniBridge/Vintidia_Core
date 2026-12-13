@extends('admin.layout')
@section('title', __('Your account'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Your account') }}</h1><p>{{ __('Changing the password signs out your other devices.') }}</p></div></div>
<section class="card mb-3" style="max-width:880px"><div class="card-body"><form class="vx-lang-pick" method="post" action="/language">@csrf<div><h2 class="card-title mb-1">{{ __('Language') }}</h2><p class="text-secondary mb-0">{{ __('Your default language. The center opens in it on every device.') }}</p></div><div class="d-flex gap-2 align-items-center"><label class="visually-hidden" for="locale">{{ __('Language') }}</label><select class="form-select" id="locale" name="locale">@foreach (\App\Support\Languages::all() as $code => $name)<option value="{{ $code }}" lang="{{ $code }}" @selected(auth()->user()->locale === $code)>{{ $name }}</option>@endforeach</select><button class="btn btn-primary" type="submit">{{ __('Save') }}</button></div></form></div></section>
<form data-edit method="post" action="/account" style="max-width:880px">@csrf @method('put')
@include('admin.errors')
@include('admin.person-fields', ['p' => auth()->user(), 'self' => true])
<section class="card mt-3"><div class="card-header"><div><h2 class="card-title mb-0">{{ __('Password') }}</h2><div class="hint">{{ __('Type your current password to save any change on this page.') }}</div></div></div><div class="card-body"><div class="row g-3">
    @foreach ([['password', __('New password'), 'new-password', false], ['password_confirmation', __('Repeat the new password'), 'new-password', false], ['current_password', __('Current password'), 'current-password', true]] as [$k, $label, $ac, $req])
    <div class="{{ $k === 'current_password' ? 'col-12' : 'col-md-6' }}"><label class="form-label" for="{{ $k }}">{{ $label }}</label><input @class(['form-control', 'is-invalid' => $errors->has($k)]) id="{{ $k }}" name="{{ $k }}" type="password" autocomplete="{{ $ac }}" value="" @required($req)>@error($k)<div class="invalid-feedback">{{ $message }}</div>@enderror @if ($k === 'password')<div class="form-hint mt-1">{{ __('At least 10 characters. Leave empty to keep it.') }}</div>@endif</div>@endforeach
</div></div></section><div class="save-bar"><button class="btn btn-primary" type="submit">{{ __('Save account') }}</button><span class="dirty" hidden>{{ __('Unsaved changes') }}</span></div></form>
@endsection
