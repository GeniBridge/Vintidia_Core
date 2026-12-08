@php $pct = round($done / count($steps) * 100); $me = auth()->user(); @endphp
<section class="card vx-card">
    <div class="vx-card-head"><div><h2>{{ __('Get set up') }}</h2><p>{{ __(':done of :total steps complete', ['done' => $done, 'total' => count($steps)]) }}</p></div><div class="vx-ring" style="--p:{{ $pct }}" role="img" aria-label="{{ __(':p% complete', ['p' => $pct]) }}"><span>{{ $pct }}%</span></div></div>
    <ol class="vx-steps">@foreach ($steps as [$t, $d, $ok, $url, $perm])
        <li @class(['done' => $ok])>@if (! $ok && $me->can($perm))<a href="{{ $url }}">@else<div>@endif<i aria-hidden="true">@if ($ok)<x-ti name="check" />@endif</i><span><strong>{{ __($t) }}</strong><small>{{ $ok ? __('Done') : __($d) }}</small></span>@if (! $ok && $me->can($perm))</a>@else</div>@endif</li>
    @endforeach</ol>
</section>
