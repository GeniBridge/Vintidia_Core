@extends('admin.layout')
@section('title', __('Activity log'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Activity log') }}</h1><p>{{ __('Who changed what. Times are in UTC.') }}</p></div></div>
<div class="card"><div class="ix-bar"><form class="ix-find" action="/activity"><x-ti name="search" /><input class="form-control" type="search" name="q" value="{{ $q }}" placeholder="{{ __('Search the log') }}" aria-label="{{ __('Search the log') }}" maxlength="80"></form>@if ($q !== '')<a class="btn" href="/activity">{{ __('Clear') }}</a>@endif</div>
@if ($rows->isEmpty())<div class="empty-ix"><span class="tile"><x-ti name="history" /></span><strong>{{ __('Nothing here') }}</strong></div>@else<div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ __('When') }}</th><th>{{ __('Who') }}</th><th>{{ __('Action') }}</th><th>{{ __('What') }}</th><th>{{ __('Details') }}</th></tr></thead><tbody>@foreach ($rows as $l)<tr><td class="text-secondary text-nowrap">{{ $l->created_at->translatedFormat('d M Y, H:i') }}</td><td>{{ $l->user_name }}</td><td><span class="badge soft">{{ __($l->action) }}</span></td><td dir="auto">{{ $l->target }}</td><td class="text-secondary">{{ $l->details }}</td></tr>@endforeach</tbody></table></div>@if ($rows->hasPages())<div class="card-footer">{{ $rows->links('pagination::bootstrap-5') }}</div>@endif @endif</div>
@endsection
