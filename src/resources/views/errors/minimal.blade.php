@php
    // Error pages can run before the language middleware (for example a 404): use the visitor's language cookie.
    try {
        $want = (string) request()->cookie('vx_lang');
        if ($want !== '' && array_key_exists($want, \App\Support\Languages::all())) app()->setLocale($want);
        $rtl = \App\Support\Languages::rtl(app()->getLocale());
    } catch (\Throwable) { $rtl = false; }
    $code = trim($__env->yieldContent('code'));
    $text = [
        '401' => ['You need to sign in', 'Sign in to open this page.'],
        '403' => ['You do not have access to this page', 'Your role does not include this page. Ask an administrator if you need it.'],
        '404' => ['Page not found', 'The page does not exist, was moved, or its plugin is switched off.'],
        '419' => ['The page expired', 'The form was open too long. Go back, reload the page and try again.'],
        '429' => ['Too many tries', 'Wait a minute, then try again.'],
        '500' => ['Something went wrong', 'The error was recorded. Try again in a moment.'],
        '503' => ['Down for maintenance', 'The system is being updated. Try again in a few minutes.'],
    ][$code] ?? [trim($__env->yieldContent('message')) ?: 'Something went wrong', ''];
    $signedIn = rescue(fn () => auth()->check(), false, false);
@endphp
<!doctype html>
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ __($text[0]) }} · {{ config('brand.name', config('app.name')) }}</title>
    <link rel="icon" href="/favicon.ico?v=kit2" sizes="any">
    <link rel="icon" href="/favicon.svg?v=kit2" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png?v=kit2">
    @vite([$rtl ? 'resources/css/admin-rtl.css' : 'resources/css/admin.css'])
</head>
<body>
<div class="vx-signin vx-error">
    <main class="vx-signin-main">
        <div class="vx-signin-card">
            <a class="vx-signin-brand" href="/" aria-label="{{ config('brand.name') }}">@include('brand.lockup')</a>
            <p class="vx-error-code">{{ __('Error :code', ['code' => $code]) }}</p>
            <h1>{{ __($text[0]) }}</h1>
            @if ($text[1])<p>{{ __($text[1]) }}</p>@endif
            <div class="vx-error-actions">
                @if ($code === '401' || ($code === '419' && ! $signedIn))<a class="btn btn-primary" href="/login">{{ __('Sign in') }}</a>
                @else<a class="btn btn-primary" href="/"><x-ti name="home" />{{ __('Back to the dashboard') }}</a>@endif
            </div>
        </div>
    </main>
    <footer class="vx-signin-foot">
        <span>© {{ now()->year }} {{ config('brand.name') }}</span>
        <span><x-ti name="shield-lock" />{{ __('Encrypted connection') }}</span>
    </footer>
</div>
</body>
</html>
