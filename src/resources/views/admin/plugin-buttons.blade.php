@foreach ($items as $b)@php $cls = 'btn'.($b['kind'] === 'primary' ? ' btn-primary' : ($b['kind'] === 'danger' ? ' btn-danger' : '')); @endphp
@if ($b['to'])<a class="{{ $cls }}" href="{{ $b['to'] }}">{{ $b['label'] }}</a>
@else<form method="post" action="/apps/{{ $a->handle }}/{{ $key }}/{{ $b['action'] }}{{ request()->getQueryString() ? '?'.request()->getQueryString() : '' }}" @if ($b['ask']) data-ask="{{ $b['ask'] }}" @endif>@csrf @foreach ($b['with'] as $n => $v)<input type="hidden" name="{{ $n }}" value="{{ $v }}">@endforeach<button class="{{ $cls }}" type="submit">{{ $b['label'] }}</button></form>@endif
@endforeach
