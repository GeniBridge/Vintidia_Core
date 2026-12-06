@extends('admin.layout')
@section('title', __('Search'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Search') }}</h1><p>{{ $q === '' ? __('Type a word in the search box.') : __('Results for “:q”', ['q' => $q]) }}</p></div></div>
<div class="main-col">
@if ($projects->isEmpty() && $countries->isEmpty() && $users->isEmpty())<div class="card"><div class="empty-ix"><span class="tile"><x-ti name="search" /></span><strong>{{ __('Nothing found') }}</strong>{{ __('Type at least two letters.') }}</div></div>@endif
@if ($projects->isNotEmpty())<section class="card"><div class="card-header"><h2 class="card-title mb-0">{{ __('Projects') }}</h2></div><div class="list-group list-group-flush list-ix">@foreach ($projects as $p)<a class="list-group-item list-group-item-action" href="/projects/{{ $p->id }}"><span class="tile"><x-ti name="stack-2" /></span><span class="grow"><strong>{{ $p->name }}</strong><small>{{ $p->url ?: $p->division }}</small></span></a>@endforeach</div></section>@endif
@if ($countries->isNotEmpty())<section class="card"><div class="card-header"><h2 class="card-title mb-0">{{ __('Countries') }}</h2></div><div class="list-group list-group-flush list-ix">@foreach ($countries as $c)<a class="list-group-item list-group-item-action" href="/countries/{{ $c->id }}"><span class="tile"><x-ti name="world" /></span><span class="grow"><strong>{{ local_name($c->name, $c->code) }}</strong><small>{{ $c->is_default ? __('Default profile') : $c->code }}</small></span></a>@endforeach</div></section>@endif
@if ($users->isNotEmpty())<section class="card"><div class="card-header"><h2 class="card-title mb-0">{{ __('Users') }}</h2></div><div class="list-group list-group-flush list-ix">@foreach ($users as $u)<a class="list-group-item list-group-item-action" href="{{ auth()->user()->can('users.manage') ? '/users/'.$u->id : '/users' }}"><span class="tile fw-bold">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span><span class="grow"><strong>{{ $u->name }}</strong><small>{{ $u->email }}</small></span></a>@endforeach</div></section>@endif
</div>
@endsection
