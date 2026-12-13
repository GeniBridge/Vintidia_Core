@extends('admin.layout')
@section('title', __('Bookings'))
@section('main')
<div class="ix-head">
  <div><h1>{{ __('Bookings') }}</h1><p>{{ __('Appointments and who they are for') }}</p></div>
  @can('bookings.create')
    <a class="btn btn-primary" href="/bookings/new"><x-ti name="plus" />{{ __('New booking') }}</a>
  @endcan
</div>
<div class="card">
  @if ($rows->isEmpty())
    <div class="empty-ix"><span class="tile"><x-ti name="calendar" /></span><strong>{{ __('No bookings yet') }}</strong>{{ __('Add the first booking.') }}</div>
  @else
    <div class="table-responsive"><table class="table card-table">
      <thead><tr><th>{{ __('Day') }}</th><th>{{ __('Customer') }}</th><th>{{ __('Note') }}</th></tr></thead>
      <tbody>
      @foreach ($rows as $b)
        <tr><td>{{ $b->day->format('Y-m-d') }}</td><td><a href="/bookings/{{ $b->id }}">{{ $b->customer }}</a></td><td>{{ $b->note }}</td></tr>
      @endforeach
      </tbody>
    </table></div>
  @endif
</div>
{{ $rows->links() }}
@endsection
