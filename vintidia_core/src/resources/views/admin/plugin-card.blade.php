<section class="card vx-card"><div class="vx-card-head"><div><h2>{{ $card['title'] }}</h2></div><a class="btn btn-sm" href="/apps/{{ $a->handle }}/home">{{ __('Open') }}</a></div>
<div data-load="/apps/{{ $a->handle }}/cards/{{ $card['key'] }}" data-fail="{{ __('This card could not be loaded.') }}"><div class="px-3 pb-3 text-secondary">{{ __('Loading…') }}</div></div></section>
