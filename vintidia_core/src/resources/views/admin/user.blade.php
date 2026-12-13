@extends('admin.layout')
@php
    $new = ! $u->exists;
    // one role per person; people saved earlier with several roles show the first one (Super admin first)
    $mine = (int) old('role', $new ? 0 : ($u->roles->sortByDesc('is_super')->first()?->id ?? 0));
@endphp
@section('title', $new ? __('Add user') : $u->name)
@section('main')
<div class="ix-head"><div><div class="ix-crumb"><a href="/users">{{ __('Users') }}</a></div><h1>{{ $new ? __('Add user') : $u->name }}</h1></div></div>
@include('admin.errors')
<form data-edit method="post" action="/users{{ $new ? '' : '/'.$u->id }}">@csrf @unless ($new)@method('put')@endunless
<div class="row g-3">
    <div class="col-lg-7">@include('admin.person-fields', ['p' => $u])</div>
    <div class="col-lg-5">
        <section class="card"><div class="card-header"><div><h2 class="card-title mb-0">{{ __('Role') }}</h2><div class="hint">{{ __('Choose one role. It decides what this person can see and change.') }}</div></div></div>
            <div @class(['list-group list-group-flush', 'is-invalid' => $errors->has('role')]) role="radiogroup" aria-label="{{ __('Role') }}">
            @foreach ($roles as $r)@php $has = $mine === $r->id; $ok = $has || $give($r); @endphp
                <label class="list-group-item d-flex gap-3 {{ $ok ? '' : 'opacity-50' }}"><input class="form-check-input flex-shrink-0 mt-1" type="radio" name="role" value="{{ $r->id }}" @checked($has) @disabled(! $ok) required><span><b class="d-block">{{ __($r->name) }}</b><span class="text-secondary">{{ __($r->description) }}</span></span></label>
            @endforeach
            </div>
            @error('role')<div class="card-body pt-0"><div class="invalid-feedback d-block">{{ $message }}</div></div>@enderror
        </section>
        <section class="card mt-3"><div class="card-header"><h2 class="card-title mb-0">{{ __('Sign-in') }}</h2></div><div class="card-body"><div class="row g-3">
            <div class="col-12"><label class="form-label" for="password">{{ $new ? __('First password') : __('New password') }}</label><div class="input-group"><input @class(['form-control', 'is-invalid' => $errors->has('password')]) id="password" name="password" type="password" autocomplete="new-password" minlength="10" maxlength="255" @required($new)><button class="btn btn-icon" style="width:48px" type="button" data-reveal="password" aria-label="{{ __('Show password') }}"><x-ti name="eye" /></button></div><div class="form-hint mt-1">{{ __('At least 10 characters.') }} {{ $new ? __('Give it to them in a safe way. They must change it at the first sign-in.') : __('Leave empty to keep it. If you set one, they must change it at the next sign-in.') }}</div></div>
            <div class="col-12"><label class="form-check form-switch mb-0"><input class="form-check-input" type="checkbox" role="switch" name="is_active" value="1" @checked(old('_token') ? old('is_active') : $u->is_active)><span class="form-check-label fw-medium">{{ __('Can sign in') }}</span></label></div>
        </div></div></section>
    </div>
</div>
<div class="save-bar"><button class="btn btn-primary" type="submit">{{ $new ? __('Add user') : __('Save user') }}</button><a class="btn" href="/users">{{ $new ? __('Cancel') : __('Back to list') }}</a><span class="dirty" hidden>{{ __('Unsaved changes') }}</span></div></form>
@endsection
