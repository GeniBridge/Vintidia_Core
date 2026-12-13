{{-- Person, phone and address fields, shared by Users → Add/Edit and Your account. Needs $p (the user). --}}
@php
    $countries = \App\Support\Countries::all();
    $val = fn ($k) => old($k, $p->{$k});
    $num = fn ($k) => old($k, \App\Support\Countries::national($p->{$k}));
    $bad = fn ($k) => $errors->has($k);
@endphp
<section class="card"><div class="card-header"><h2 class="card-title mb-0">{{ __('Person') }}</h2></div><div class="card-body"><div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="first_name">{{ __('First name') }}</label><input @class(['form-control', 'is-invalid' => $bad('first_name')]) id="first_name" name="first_name" value="{{ $val('first_name') }}" maxlength="60" autocomplete="given-name" required>@error('first_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="last_name">{{ __('Last name') }} <span class="text-secondary fw-normal">({{ __('optional') }})</span></label><input @class(['form-control', 'is-invalid' => $bad('last_name')]) id="last_name" name="last_name" value="{{ $val('last_name') }}" maxlength="60" autocomplete="family-name">@error('last_name')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-12"><label class="form-label" for="email">{{ __('Email') }}</label><input @class(['form-control', 'is-invalid' => $bad('email')]) id="email" name="email" type="email" value="{{ $val('email') }}" maxlength="255" autocomplete="{{ ($self ?? false) ? 'username' : 'off' }}" required>@error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
</div></div></section>

<section class="card mt-3"><div class="card-header"><div><h2 class="card-title mb-0">{{ __('Phone') }}</h2><div class="hint">{{ __('Choose the country, then type the number as people dial it there.') }}</div></div></div><div class="card-body"><div class="row g-3">
    @foreach (['phone' => __('Phone'), 'whatsapp' => 'WhatsApp'] as $k => $label)
    <div class="col-md-6">
        <div class="d-flex align-items-center justify-content-between gap-2 vx-label-row"><label class="form-label mb-0" for="{{ $k }}">{{ $label }}</label>
            @if ($k === 'whatsapp')<button class="btn btn-sm vx-copy-phone" type="button" data-copy-phone><x-ti name="copy" />{{ __('Same as phone') }}</button>@endif</div>
        <div @class(['input-group vx-phone', 'is-invalid' => $bad($k) || $bad($k.'_country')])>
            <select @class(['form-select', 'is-invalid' => $bad($k.'_country')]) name="{{ $k }}_country" id="{{ $k }}_country" aria-label="{{ __('Country code for :field', ['field' => $label]) }}" autocomplete="{{ $k === 'phone' ? 'tel-country-code' : 'off' }}">
                <option value="">{{ __('Code') }}</option>
                @foreach ($countries as $c)<option value="{{ $c['code'] }}" @selected($val($k.'_country') === $c['code'])>{{ $c['flag'] }} {{ $c['dial'] }} · {{ $c['name'] }}</option>@endforeach
            </select>
            <input @class(['form-control', 'is-invalid' => $bad($k)]) id="{{ $k }}" name="{{ $k }}" type="tel" inputmode="tel" value="{{ $num($k) }}" maxlength="30" autocomplete="{{ $k === 'phone' ? 'tel-national' : 'off' }}" dir="ltr">
        </div>
        @error($k)<div class="invalid-feedback d-block">{{ $message }}</div>@enderror @error($k.'_country')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
    </div>
    @endforeach
</div></div></section>

<section class="card mt-3"><div class="card-header"><h2 class="card-title mb-0">{{ __('Address') }}</h2></div><div class="card-body"><div class="row g-3">
    <div class="col-md-6"><label class="form-label" for="country">{{ __('Country') }}</label><select @class(['form-select', 'is-invalid' => $bad('country')]) id="country" name="country" autocomplete="country" data-country><option value="">{{ __('Choose…') }}</option>@foreach ($countries as $c)<option value="{{ $c['code'] }}" @selected($val('country') === $c['code'])>{{ $c['flag'] }} {{ $c['name'] }}</option>@endforeach</select>@error('country')<div class="invalid-feedback">{{ $message }}</div>@enderror</div>
    <div class="col-md-6"><label class="form-label" for="region">{{ __('State, province or region') }}</label><input @class(['form-control', 'is-invalid' => $bad('region')]) id="region" name="region" value="{{ $val('region') }}" maxlength="80" autocomplete="address-level1"></div>
    <div class="col-md-8"><label class="form-label" for="city">{{ __('City') }}</label><input @class(['form-control', 'is-invalid' => $bad('city')]) id="city" name="city" value="{{ $val('city') }}" maxlength="80" autocomplete="address-level2"></div>
    <div class="col-md-4"><label class="form-label" for="postal_code">{{ __('Postal code') }}</label><input @class(['form-control', 'is-invalid' => $bad('postal_code')]) id="postal_code" name="postal_code" value="{{ $val('postal_code') }}" maxlength="16" autocomplete="postal-code" dir="ltr"></div>
    <div class="col-12"><label class="form-label" for="address_line1">{{ __('Street and number') }}</label><input @class(['form-control', 'is-invalid' => $bad('address_line1')]) id="address_line1" name="address_line1" value="{{ $val('address_line1') }}" maxlength="120" autocomplete="address-line1"></div>
    <div class="col-12"><label class="form-label" for="address_line2">{{ __('Apartment, floor, building') }} <span class="text-secondary fw-normal">({{ __('optional') }})</span></label><input @class(['form-control', 'is-invalid' => $bad('address_line2')]) id="address_line2" name="address_line2" value="{{ $val('address_line2') }}" maxlength="120" autocomplete="address-line2"></div>
</div></div></section>
