{{-- Dashboard card of the Projects plugin (main column). Data: $projects --}}
@php $statusKey = ['live' => 'live', 'building' => 'building', 'planned' => 'planned', 'paused' => 'paused']; @endphp
<section class="card vx-card">
    <div class="vx-card-head"><div><h2>{{ __('Projects') }}</h2><p>{{ __('Recently updated') }}</p></div><a class="vx-link" href="/projects">{{ __('View all') }}</a></div>
    @if ($projects->isEmpty())
        <div class="vx-empty"><span><x-ti name="stack-2" /></span><strong>{{ __('No projects yet') }}</strong><p>{{ __('Add the first project.') }}</p>@can('projects.create')<a class="btn btn-primary" href="/projects/new"><x-ti name="plus" />{{ __('New project') }}</a>@endcan</div>
    @else
        <div class="table-responsive"><table class="table vx-table mb-0"><thead><tr><th>{{ __('Project') }}</th><th>{{ __('Status') }}</th><th class="text-end">{{ __('Updated') }}</th></tr></thead><tbody>
        @foreach ($projects as $p)<tr><td><a class="vx-row-title" href="/projects/{{ $p->id }}"><span class="vx-mono">{{ mb_strtoupper(mb_substr($p->name, 0, 1)) }}</span><span><strong>{{ $p->name }}</strong><small>{{ $p->url ? preg_replace('#^https?://#', '', $p->url) : ($p->division ?: '—') }}</small></span></a></td><td><span class="vx-status s-{{ $statusKey[$p->status] ?? 'planned' }}"><i></i>{{ __(\Modules\Projects\Models\Project::STATUS[$p->status] ?? $p->status) }}</span></td><td class="text-end text-secondary">{{ $p->updated_at->diffForHumans(short: true) }}</td></tr>@endforeach
        </tbody></table></div>
    @endif
</section>
