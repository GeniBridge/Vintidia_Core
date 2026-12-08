@extends('admin.layout')
@section('title', \App\Support\Languages::name($code))
@section('main')
<div class="ix-head"><div><div class="ix-crumb"><a href="/languages">{{ __('Languages') }}</a></div><h1 lang="{{ $code }}">{{ \App\Support\Languages::name($code) }}</h1><p>{{ __(':n of :total texts translated (:p%). Empty boxes are shown in English.', ['n' => $n, 'total' => $total, 'p' => $pct]) }}</p></div>
    <div class="d-flex gap-2 flex-wrap">
        <form method="post" action="/languages/{{ $code }}">@csrf @method('put')<input type="hidden" name="on" value="{{ ($lang['on'] ?? false) ? 0 : 1 }}"><button class="btn {{ ($lang['on'] ?? false) ? '' : 'btn-primary' }}" type="submit"><x-ti name="power" />{{ ($lang['on'] ?? false) ? __('Switch off') : __('Switch on') }}</button></form>
    </div>
</div>
@include('admin.errors')

<div class="card">
    <div class="ix-bar">
        <div class="vx-seg" role="group" aria-label="{{ __('Show') }}"><a @class(['on' => $show === 'missing']) href="/languages/{{ $code }}{{ $q !== '' ? '?q='.urlencode($q) : '' }}">{{ __('Not translated') }}</a><a @class(['on' => $show === 'all']) href="/languages/{{ $code }}?show=all{{ $q !== '' ? '&q='.urlencode($q) : '' }}">{{ __('All texts') }}</a></div>
        <form class="ix-find" method="get" action="/languages/{{ $code }}">@if ($show === 'all')<input type="hidden" name="show" value="all">@endif<x-ti name="search" /><input class="form-control" type="search" name="q" value="{{ $q }}" placeholder="{{ __('Find a text') }}" aria-label="{{ __('Find a text') }}" maxlength="80"></form>
        <span class="ix-note ms-auto">{{ trans_choice(':n text|:n texts', $page->total(), ['n' => $page->total()]) }}</span>
    </div>
    @if ($page->isEmpty())
        <div class="empty-ix"><span class="tile"><x-ti name="check" /></span><strong>{{ $show === 'missing' && $q === '' ? __('Everything is translated') : __('Nothing found') }}</strong></div>
    @else
    <form method="post" action="/languages/{{ $code }}/texts">@csrf @method('put')
        <div class="table-responsive"><table class="table mb-0"><thead><tr><th style="width:45%">{{ __('English') }}</th><th>{{ \App\Support\Languages::name($code) }}</th></tr></thead><tbody>
        @foreach ($page as $i => $k)
            <tr><td class="text-secondary" lang="en" dir="ltr"><label for="t{{ $i }}">{{ $k }}</label><input type="hidden" name="k[{{ $i }}]" value="{{ $k }}"></td>
                <td><textarea @class(['form-control', 'is-invalid' => $errors->has("t.$i")]) id="t{{ $i }}" name="t[{{ $i }}]" rows="1" lang="{{ $code }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" maxlength="2000">{{ old("t.$i", $texts[$k] ?? '') }}</textarea>@error("t.$i")<div class="invalid-feedback">{{ $message }}</div>@enderror</td></tr>
        @endforeach
        </tbody></table></div>
        <div class="card-footer d-flex align-items-center gap-2 flex-wrap"><button class="btn btn-primary" type="submit"><x-ti name="check" />{{ __('Save this page') }}</button>@if ($page->hasPages())<div class="ms-auto">{{ $page->links('pagination::bootstrap-5') }}</div>@endif</div>
    </form>
    @endif
</div>
@endsection
