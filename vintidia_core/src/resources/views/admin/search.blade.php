@extends('admin.layout')
@section('title', __('Search'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Search') }}</h1><p>{{ $q === '' ? __('Type a word in the search box.') : __('Results for “:q”', ['q' => $q]) }}</p></div></div>
<div class="main-col">
@if (! $groups)<div class="card"><div class="empty-ix"><span class="tile"><x-ti name="search" /></span><strong>{{ __('Nothing found') }}</strong>{{ __('Type at least two letters.') }}</div></div>@endif
@foreach ($groups as $g)<section class="card"><div class="card-header"><h2 class="card-title mb-0">{{ __($g['title']) }}</h2></div><div class="list-group list-group-flush list-ix">@foreach ($g['rows'] as $x)<a class="list-group-item list-group-item-action" href="{{ $x['url'] }}">@if ($g['icon'])<span class="tile"><x-ti :name="$g['icon']" /></span>@else<span class="tile fw-bold">{{ mb_strtoupper(mb_substr($x['title'], 0, 1)) }}</span>@endif<span class="grow"><strong>{{ $x['title'] }}</strong><small>{{ $x['sub'] }}</small></span></a>@endforeach</div></section>@endforeach
</div>
@endsection
