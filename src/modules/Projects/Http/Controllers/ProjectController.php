<?php

namespace Modules\Projects\Http\Controllers;

use App\Apps\Events;
use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use Modules\Projects\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Projects plugin: list, add, edit, delete. `php artisan module:make` copies this plugin as a template. */
class ProjectController extends Controller
{
    public function index() { return view('projects::index', ['rows' => Project::orderBy('sort')->get()]); }

    public function create() { return view('projects::edit', ['p' => new Project(['status' => 'planned'])]); }

    public function edit(int $id) { return view('projects::edit', ['p' => Project::findOrFail($id)]); }

    public function store(Request $r) { return $this->save($r, new Project(['sort' => (int) Project::max('sort') + 1])); }

    public function update(Request $r, int $id) { return $this->save($r, Project::findOrFail($id)); }

    /** The same rules for the form and the API. */
    public static function rules(Project $p): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('projects')->ignore($p->id)],
            'division' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in(array_keys(Project::STATUS))],
            'url' => ['nullable', 'url:https', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }

    private function save(Request $r, Project $p)
    {
        $new = ! $p->exists;
        $d = $r->validate(self::rules($p), ['url.url' => __('Use a full https:// address.')], ['slug' => __('short name'), 'division' => __('area'), 'url' => __('web address')]);
        $p->fill(['division' => $d['division'] ?? '', 'url' => $d['url'] ?? ''] + $d)->save();
        AdminLog::add($new ? 'Added project' : 'Changed project', $p->name);
        Events::fire($new ? 'project.created' : 'project.changed', ProjectApiController::one($p));
        return redirect("/projects/{$p->id}")->with('ok', $new ? __('Project added.') : __('Saved.'));
    }

    public function destroy(int $id)
    {
        $p = Project::findOrFail($id);
        AdminLog::add('Deleted project', $p->name);
        Events::fire('project.deleted', ['id' => $p->id, 'name' => $p->name]);
        $p->delete();
        return redirect('/projects')->with('ok', __('Project deleted from this list.'));
    }
}
