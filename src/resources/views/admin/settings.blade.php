@extends('admin.layout')
@section('title', __('Settings'))
@section('main')
<div class="ix-head"><div><h1>{{ __('Settings') }}</h1><p>{{ __('The name of this system and the main website.') }}</p></div></div>
@if ($errors->any())<div class="alert alert-danger" role="alert"><div><b>{{ __('Please check the marked fields.') }}</b><ul class="mb-0 mt-1">@foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach</ul></div></div>@endif
<form data-edit method="post" action="/settings" style="max-width:880px">@csrf @method('put')<div class="main-col">
    <section class="card"><div class="card-header"><div><h2 class="card-title mb-0">{{ __('General') }}</h2><div class="hint">{{ __('Shown in the browser tab, on the sign-in page and in the top bar.') }}</div></div></div><div class="card-body"><div class="row g-3">
        <div class="col-md-6"><label class="form-label" for="name">{{ __('System name') }}</label><input @class(['form-control', 'is-invalid' => $errors->has('name')]) id="name" name="name" value="{{ old('name', $general['name'] ?? config('app.name')) }}" maxlength="60" required>@error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
        <div class="col-md-6"><label class="form-label" for="website">{{ __('Main website') }}</label><input @class(['form-control', 'is-invalid' => $errors->has('website')]) id="website" name="website" type="url" value="{{ old('website', $general['website'] ?? '') }}" placeholder="{{ __('https://') }}" maxlength="255">@error('website')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    </div></div></section>
</div><div class="save-bar"><button class="btn btn-primary" type="submit">{{ __('Save settings') }}</button><span class="dirty" hidden>{{ __('Unsaved changes') }}</span></div></form>
@endsection
