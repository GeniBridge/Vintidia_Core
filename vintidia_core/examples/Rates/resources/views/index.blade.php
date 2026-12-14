@extends('admin.layout')
@section('title', __('Exchange rates'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Exchange rates') }}</h1><p>{{ __('For 1 US dollar.') }}</p></div>
@can('rates.edit')@if ($ready)<form method="post" action="/rates">@csrf<button class="btn btn-primary" type="submit"><x-ti name="refresh" />{{ __('Update rates') }}</button></form>@endif @endcan</div>
@include('admin.errors')
<div class="card">@if ($rows->isEmpty())<div class="empty-ix"><span class="tile"><x-ti name="scale" /></span><strong>{{ __('No rates yet') }}</strong>{{ $ready ? __('Press Update rates.') : __('Switch on the connection in Tools → Connections first.') }}</div>
@else<div class="table-responsive"><table class="table mb-0"><thead><tr><th>{{ __('Currency') }}</th><th>{{ __('Rate') }}</th><th>{{ __('Updated') }}</th></tr></thead><tbody>@foreach ($rows as $x)<tr><td><strong>{{ $x->code }}</strong></td><td dir="ltr" style="text-align:start">{{ rtrim(rtrim(number_format((float) $x->rate, 4), '0'), '.') }}</td><td class="text-secondary">{{ $x->updated_at->diffForHumans() }}</td></tr>@endforeach</tbody></table></div>@endif</div>
<p class="small text-secondary mt-2"><a href="https://www.exchangerate-api.com" target="_blank" rel="noopener" dir="ltr">Rates By Exchange Rate API</a></p>
@endsection
