<section class="card vx-card">
    <div class="vx-card-head">
        <div><h2>{{ __('Activity') }}</h2><p>{{ __('Changes made in the center per day') }}</p></div>
        <div class="vx-seg" role="group" aria-label="{{ __('Period') }}">@foreach ([7, 14, 30] as $n)<button type="button" data-range="{{ $n }}" @class(['on' => $n === 14]) aria-pressed="{{ $n === 14 ? 'true' : 'false' }}">{{ __(':n days', ['n' => $n]) }}</button>@endforeach</div>
    </div>
    <div class="vx-chart-sum"><b data-total>0</b><span data-total-label>{{ __('actions in the last :d days', ['d' => 14]) }}</span></div>
    <div class="vx-chart" data-chart='@json($chart)' data-range="14"><div class="vx-chart-plot" role="img" aria-label="{{ __('Actions per day') }}"></div><div class="vx-tip" role="status" hidden></div></div>
    <table class="visually-hidden"><caption>{{ __('Actions per day, last 30 days') }}</caption><thead><tr><th>{{ __('Day') }}</th><th>{{ __('Actions') }}</th></tr></thead><tbody>@foreach ($chart as $c)<tr><td>{{ $c['label'] }}</td><td>{{ $c['n'] }}</td></tr>@endforeach</tbody></table>
</section>
