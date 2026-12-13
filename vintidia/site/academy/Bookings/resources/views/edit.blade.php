@extends('admin.layout')
@php $new = ! $b->exists; $locked = ! auth()->user()->can($new ? 'bookings.create' : 'bookings.edit'); @endphp
@section('title', $new ? __('New booking') : $b->customer)
@section('main')
<div class="ix-head"><h1>{{ $new ? __('New booking') : $b->customer }}</h1></div>
@include('admin.errors')
<form method="post" action="/bookings{{ $new ? '' : '/'.$b->id }}">
  @csrf
  @unless ($new) @method('put') @endunless
  <section class="card"><fieldset class="card-body" @disabled($locked)>
    <div class="mb-3"><label class="form-label" for="customer">{{ __('Customer') }}</label>
      <input class="form-control" id="customer" name="customer" value="{{ old('customer', $b->customer) }}" maxlength="80" required></div>
    <div class="mb-3"><label class="form-label" for="day">{{ __('Day') }}</label>
      <input class="form-control" id="day" name="day" type="date" value="{{ old('day', $b->day?->format('Y-m-d')) }}" required></div>
    <div><label class="form-label" for="note">{{ __('Note') }}</label>
      <input class="form-control" id="note" name="note" value="{{ old('note', $b->note) }}" maxlength="300"></div>
  </fieldset></section>
  @unless ($locked)
    <div class="save-bar"><button class="btn btn-primary">{{ __('Save booking') }}</button><a class="btn" href="/bookings">{{ __('Cancel') }}</a></div>
  @endunless
</form>
@endsection
