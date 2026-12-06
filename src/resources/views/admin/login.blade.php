@extends('admin.base')
@section('title', __('Sign in'))
@section('body')
<div class="login">
    <aside>
        <a class="ix-brand" href="/">@include(app()->getLocale() === 'ar' ? 'admin.logo-ar' : 'admin.logo')</a>
        @include(app()->getLocale() === 'ar' ? 'admin.tagline-ar' : 'admin.tagline')
    </aside>
    <main><form method="post" action="/login">
        @csrf
        <h1>{{ __('Sign in') }}</h1><p class="text-secondary mb-4">{{ __('Use your Vintidia account.') }}</p>
        @error('email')<div class="alert alert-danger" role="alert">{{ $message }}</div>@enderror
        <div class="mb-3"><label class="form-label" for="email">{{ __('Email') }}</label><input class="form-control" id="email" name="email" type="email" value="{{ old('email') }}" autocomplete="username" required autofocus></div>
        <div class="mb-3"><label class="form-label" for="password">{{ __('Password') }}</label><div class="input-group"><input class="form-control" id="password" name="password" type="password" autocomplete="current-password" required><button class="btn btn-icon" style="width:52px" type="button" data-reveal="password" aria-label="{{ __('Show password') }}"><x-ti name="eye" /></button></div></div>
        <label class="form-check mb-4"><input class="form-check-input" type="checkbox" name="remember" value="1"><span class="form-check-label">{{ __('Keep me signed in') }}</span></label>
        <button class="btn btn-primary" type="submit">{{ __('Sign in') }}</button>
    </form>
    <form class="vx-login-lang" method="post" action="/language" aria-label="{{ __('Language') }}">@csrf @foreach (\App\Support\Markets::LANGS as $code => $name)<button type="submit" name="locale" value="{{ $code }}" lang="{{ $code }}" @if (app()->getLocale() === $code) aria-current="true" @endif>{{ $name }}</button>@endforeach</form></main>
</div>
@endsection
