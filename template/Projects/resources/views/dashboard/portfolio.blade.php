{{-- Dashboard card of the Projects plugin (side column). Data: $status --}}
<section class="card vx-card">
    <div class="vx-card-head"><div><h2>{{ __('Portfolio') }}</h2><p>{{ __('Projects by status') }}</p></div></div>
    @php $total = $status->sum('n'); @endphp
    <div class="vx-stack" role="img" aria-label="{{ __('Projects by status') }}">@if ($total)@foreach ($status as $k => $s)@if ($s['n'])<i class="s-{{ $k }}" style="flex:{{ $s['n'] }}" title="{{ __($s['label']) }}: {{ $s['n'] }}"></i>@endif @endforeach @else<i class="s-empty" style="flex:1"></i>@endif</div>
    <ul class="vx-legend">@foreach ($status as $k => $s)<li><i class="s-{{ $k }}"></i><span>{{ __($s['label']) }}</span><b>{{ $s['n'] }}</b></li>@endforeach</ul>
</section>
