<?php

namespace Modules\Projects;

use App\Modules\ModuleServiceProvider;
use Modules\Projects\Models\Project;

/** Projects plugin: what it adds to the core (docs/PLUGINS.md §4). */
class ProjectsServiceProvider extends ModuleServiceProvider
{
    public function boot(): void
    {
        $this->routes(__DIR__.'/routes.php');
        $this->api(__DIR__.'/api.php');
        foreach (['project.created', 'project.changed', 'project.deleted'] as $e) $this->event($e, 'projects.view');
        $this->views(__DIR__.'/resources/views');
        $this->translations(__DIR__.'/lang');

        $this->permissions('Workspace', [
            'Projects' => ['projects.view' => 'View', 'projects.edit' => 'Edit', 'projects.create' => 'Add', 'projects.delete' => 'Delete'],
        ]);
        $this->roleDefaults(['Manager' => ['projects.view', 'projects.edit', 'projects.create', 'projects.delete'], 'Viewer' => ['projects.view']]);
        $this->menu('own', 'All projects', '/projects', 'stack-2', 'projects.view', 10);
        $this->menu('own', 'New project', '/projects/new', 'plus', 'projects.create', 20);
        $this->action('New project', '/projects/new', 'plus', 'projects.create');

        $this->kpi('Projects', 'stack-2', '/projects', 'projects.view', fn () => [
            Project::count(), Project::where('created_at', '>=', now()->subDays(30))->count(), __(':n live', ['n' => Project::where('status', 'live')->count()]),
        ], 10);
        $this->card('projects::dashboard.recent', 'projects.view', fn () => ['projects' => Project::orderByDesc('updated_at')->take(6)->get()], 'main', 10, 'Projects');
        $this->card('projects::dashboard.portfolio', 'projects.view', function () {
            $n = Project::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
            return ['status' => collect(Project::STATUS)->map(fn ($label, $k) => ['label' => $label, 'n' => (int) ($n[$k] ?? 0)])];
        }, 'side', 10, 'Portfolio');
        $this->step('First project', 'A product, site or service', fn () => Project::exists(), '/projects/new', 'projects.create');

        $this->search('Projects', 'stack-2', 'projects.view', fn (string $like) => Project::where(fn ($w) => $w->where('name', 'like', $like)->orWhere('slug', 'like', $like)->orWhere('url', 'like', $like)->orWhere('division', 'like', $like))
            ->orderBy('sort')->take(12)->get()->map(fn ($p) => ['title' => $p->name, 'sub' => $p->url ?: $p->division, 'url' => "/projects/{$p->id}"]));
    }
}
