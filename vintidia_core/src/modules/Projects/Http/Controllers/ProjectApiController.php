<?php

namespace Modules\Projects\Http\Controllers;

use App\Apps\Events;
use App\Http\Controllers\Controller;
use App\Models\AdminLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Modules\Projects\Models\Project;

/** Projects for other systems and connected plugins. */
class ProjectApiController extends Controller
{
    public function index()
    {
        $p = Project::orderBy('id')->paginate(50);
        return response()->json(['data' => collect($p->items())->map(fn ($x) => self::one($x)), 'page' => $p->currentPage(), 'pages' => $p->lastPage(), 'total' => $p->total()]);
    }

    public function show(int $id)
    {
        $p = Project::find($id);
        return $p ? response()->json(['data' => self::one($p)]) : response()->json(['error' => 'not_found'], 404);
    }

    public function store(Request $r) { return $this->save($r, new Project(['status' => 'planned', 'sort' => (int) Project::max('sort') + 1])); }

    public function update(Request $r, int $id)
    {
        $p = Project::find($id);
        return $p ? $this->save($r, $p) : response()->json(['error' => 'not_found'], 404);
    }

    private function save(Request $r, Project $p)
    {
        $new = ! $p->exists;
        $in = array_intersect_key($r->json()->all(), array_flip(['name', 'slug', 'area', 'status', 'url', 'description']));
        if (array_key_exists('area', $in)) { $in['division'] = $in['area']; unset($in['area']); }
        $v = Validator::make($in + $p->only(['name', 'slug', 'division', 'status', 'url', 'description']), ['url' => ['nullable', 'url:https', 'max:255']] + ProjectController::rules($p));
        if ($v->fails()) return response()->json(['error' => 'invalid', 'fields' => $v->errors()->toArray()], 422);
        $d = $v->validated();
        $p->fill(['division' => $d['division'] ?? '', 'url' => $d['url'] ?? ''] + $d)->save();
        AdminLog::add($new ? 'Added project' : 'Changed project', $p->name, 'API');
        Events::fire($new ? 'project.created' : 'project.changed', self::one($p));
        return response()->json(['data' => self::one($p)], $new ? 201 : 200);
    }

    public static function one(Project $p): array
    {
        return ['id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'area' => $p->division, 'status' => $p->status, 'url' => $p->url, 'description' => $p->description, 'updated_at' => $p->updated_at?->toIso8601String()];
    }
}
