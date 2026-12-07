<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Example module (list, add, edit, delete). Copy it for each new list in a project. */
class ProjectController extends Controller
{
    public function index() { return view('admin.projects', ['rows' => Project::orderBy('sort')->get()]); }

    public function create() { return view('admin.project', ['p' => new Project(['status' => 'planned'])]); }

    public function edit(int $id) { return view('admin.project', ['p' => Project::findOrFail($id)]); }

    public function store(Request $r) { return $this->save($r, new Project(['sort' => (int) Project::max('sort') + 1])); }

    public function update(Request $r, int $id) { return $this->save($r, Project::findOrFail($id)); }

    private function save(Request $r, Project $p)
    {
        $new = ! $p->exists;
        $d = $r->validate([
            'name' => ['required', 'string', 'max:80'],
            'slug' => ['required', 'max:60', 'regex:/^[a-z0-9]+(-[a-z0-9]+)*$/', Rule::unique('projects')->ignore($p->id)],
            'division' => ['nullable', 'string', 'max:60'],
            'status' => ['required', Rule::in(array_keys(Project::STATUS))],
            'url' => ['nullable', 'url:https', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], ['url.url' => __('Use a full https:// address.')], ['slug' => __('short name'), 'division' => __('area'), 'url' => __('web address')]);
        $p->fill(['division' => $d['division'] ?? '', 'url' => $d['url'] ?? ''] + $d)->save();
        AdminLog::add($new ? 'Added project' : 'Changed project', $p->name);
        return redirect("/projects/{$p->id}")->with('ok', $new ? __('Project added.') : __('Saved.'));
    }

    public function destroy(int $id)
    {
        $p = Project::findOrFail($id);
        AdminLog::add('Deleted project', $p->name);
        $p->delete();
        return redirect('/projects')->with('ok', __('Project deleted from this list.'));
    }
}
