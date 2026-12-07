@extends('admin.base')
@section('title', __('Sign in'))
@section('body')
<div class="vx-signin">
    <main class="vx-signin-main">
        <form class="vx-signin-card" method="post" action="/login">
            @csrf
            <a class="vx-signin-brand" href="/" aria-label="{{ config('brand.name') }}">@include('brand.lockup')</a>
            <h1>{{ __('Sign in') }}</h1>
            <p>{{ __('Use your :name account.', ['name' => config('brand.name')]) }}</p>
            @error('email')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
            <div class="mb-3"><label class="form-label" for="email">{{ __('Email') }}</label>
                <div class="vx-field"><x-ti name="mail" /><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus></div></div>
            <div class="mb-3"><label class="form-label" for="password">{{ __('Password') }}</label>
                <div class="vx-field"><x-ti name="lock" /><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required><button class="vx-reveal" type="button" data-reveal="password" aria-label="{{ __('Show password') }}"><x-ti name="eye" /></button></div></div>
            <label class="form-check mb-4"><input class="form-check-input" type="checkbox" name="remember" value="1"><span class="form-check-label">{{ __('Keep me signed in') }}</span></label>
            <button class="btn btn-primary vx-signin-go" type="submit">{{ __('Sign in') }}<x-ti name="arrow-right" /></button>
        </form>
    </main>

    <footer class="vx-signin-foot">
        <span>© {{ now()->year }} {{ config('brand.name') }}</span>
        <span><x-ti name="shield-lock" />{{ __('Encrypted connection') }}</span>
    </footer>
</div>
@endsection
