<section class="card vx-card">
    <div class="vx-card-head"><div><h2>{{ __('Team') }}</h2><p>{{ __('Last signed in first') }}</p></div><a class="vx-link" href="/users">{{ __('View all') }}</a></div>
    <ul class="vx-people">@foreach ($team as $u)<li><span class="vx-avatar">{{ mb_strtoupper(mb_substr($u->name, 0, 1)) }}</span><span class="grow"><strong>{{ $u->name }}</strong><small>{{ $u->roles->pluck('name')->map(fn ($n) => __($n))->join(', ') ?: __('No role') }}</small></span><time>{{ $u->last_login_at ? $u->last_login_at->diffForHumans(short: true) : __('Never') }}</time></li>@endforeach</ul>
</section>
