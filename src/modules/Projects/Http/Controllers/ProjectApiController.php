<?php

namespace Modules\Projects\Http\Controllers;

use App\Http\Controllers\Controller;
use Modules\Projects\Models\Project;

/** Projects for other systems (read only). */
class ProjectApiController extends Controller
{
    public function index()
    {
        $p = Project::orderBy('id')->paginate(50);
        return response()->json(['data' => collect($p->items())->map(fn ($x) => $this->one($x)), 'page' => $p->currentPage(), 'pages' => $p->lastPage(), 'total' => $p->total()]);
    }

    public function show(int $id)
    {
        $p = Project::find($id);
        return $p ? response()->json(['data' => $this->one($p)]) : response()->json(['error' => 'not_found'], 404);
    }

    private function one(Project $p): array
    {
        return ['id' => $p->id, 'name' => $p->name, 'slug' => $p->slug, 'area' => $p->division, 'status' => $p->status, 'url' => $p->url, 'description' => $p->description, 'updated_at' => $p->updated_at?->toIso8601String()];
    }
}
