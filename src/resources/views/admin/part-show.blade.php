@if ($part === 'company')@php $n = data_get($v, 'nameEn'); @endphp<div class="text-secondary">{{ $n ?: __('No company details yet.') }}{{ data_get($v, 'taxRegistration') ? ' · Tax no. '.data_get($v, 'taxRegistration') : '' }}</div>
@elseif (! $v)<div class="text-secondary">{{ __('Nothing set yet.') }}</div>
@elseif ($part === 'taxes')@foreach ($v as $x)<span class="badge soft">{{ $x['name'] }} {{ $x['rate'] }}%</span> @endforeach
@else @foreach ($v as $x)<span class="badge soft">{{ $x['name'] }}</span> @endforeach @endif
