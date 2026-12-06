<!doctype html>
@php $rtl = app()->getLocale() === 'ar'; $words = collect(['Saved.', 'Could not save. Reload the page and try again.', 'Order saved.', 'Could not save the order.', 'Close', 'Today', ':n action', ':n actions', 'action in the last :d days', 'actions in the last :d days'])->mapWithKeys(fn ($k) => [$k => __($k)]); @endphp
<html lang="{{ app()->getLocale() }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#FFFFFF">
    <title>@yield('title', __('Dashboard')) · {{ setting('general.name', 'Vintidia Center') }}</title>
    <link rel="icon" href="/favicon.ico?v=2" sizes="any">
    <link rel="icon" href="/favicon.svg?v=2" type="image/svg+xml">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;500;600;700&family=Alexandria:wght@400;500;600;700&display=swap">
    @vite([$rtl ? 'resources/css/admin-rtl.css' : 'resources/css/admin.css', 'resources/js/admin.js'])
</head>
<body data-i18n="{{ json_encode($words) }}">
<div class="vx-loader" aria-hidden="true"><i></i></div>
@yield('body')
<div id="toasts" class="toast-container position-fixed bottom-0 end-0 p-3" style="z-index:1090"></div>
@if (session('ok'))<span data-flash="{{ session('ok') }}" hidden></span>@endif
@if (session('bad'))<span data-flash="{{ session('bad') }}" data-kind="bad" hidden></span>@endif
</body>
</html>
