@extends('admin.layout')
@php $new = ! $p->exists; $ro = ! auth()->user()->can($new ? 'projects.create' : 'projects.edit'); @endphp
@section('title', $new ? __('Add project') : $p->name)
@section('main')
<div class="ix-head"><div><div class="ix-crumb"><a href="/projects">{{ __('Projects') }}</a></div><h1>{{ $new ? __('Add project') : $p->name }}</h1></div>@unless ($new)<div class="d-flex gap-2">@if ($p->url)<a class="btn" href="{{ $p->url }}" target="_blank" rel="noopener"><x-ti name="external-link" />{{ __('Open') }}</a>@endif @can('projects.delete')<button class="btn btn-outline-danger" type="button" data-bs-toggle="modal" data-bs-target="#del" data-url="/projects/{{ $p->id }}" data-name="{{ $p->name }}"><x-ti name="trash" />{{ __('Delete') }}</button>@endcan</div>@endunless</div>
@include('admin.errors')
<div class="row g-3"><div class="col-lg-8"><form data-edit method="post" action="/projects{{ $new ? '' : '/'.$p->id }}">@csrf @unless ($new)@method('put')@endunless<section class="card"><div class="card-header"><h2 class="card-title mb-0">{{ __('Project') }}</h2></div><fieldset class="card-body" @disabled($ro)><div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="name">{{ __('Name') }}</label><input @class(['form-control', 'is-invalid' => $errors->has('name')]) id="name" name="name" value="{{ old('name', $p->name) }}" maxlength="80" required></div>
    <div class="col-md-6"><label class="form-label" for="slug">{{ __('Short name') }}</label><input @class(['form-control', 'is-invalid' => $errors->has('slug')]) id="slug" name="slug" value="{{ old('slug', $p->slug) }}" maxlength="60" @if ($new) data-slug-from="name" @endif required></div>
    <div class="col-md-6"><label class="form-label" for="division">{{ __('Area') }}</label><input class="form-control" id="division" name="division" value="{{ old('division', $p->division) }}" maxlength="60" placeholder="{{ __('For example: Website, App, Store') }}"></div>
    <div class="col-md-6"><label class="form-label" for="status">{{ __('Status') }}</label><select class="form-select" id="status" name="status">@foreach (\Modules\Projects\Models\Project::STATUS as $k => $l)<option value="{{ $k }}" @selected(old('status', $p->status) === $k)>{{ __($l) }}</option>@endforeach</select></div>
    <div class="col-12"><label class="form-label" for="url">{{ __('Web address') }}</label><input @class(['form-control', 'is-invalid' => $errors->has('url')]) id="url" name="url" type="url" value="{{ old('url', $p->url) }}" placeholder="{{ __('https://') }}" maxlength="255"></div>
    <div class="col-12"><label class="form-label" for="description">{{ __('Description') }}</label><textarea class="form-control" id="description" name="description" rows="3" maxlength="1000">{{ old('description', $p->description) }}</textarea></div>
</div></fieldset></section>@unless ($ro)<div class="save-bar"><button class="btn btn-primary" type="submit">{{ $new ? __('Add project') : __('Save project') }}</button><a class="btn" href="/projects">{{ $new ? __('Cancel') : __('Back to list') }}</a><span class="dirty" hidden>{{ __('Unsaved changes') }}</span></div>@endunless</form></div>
</div>
@endsection
