<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Manager;
use App\Modules\ModuleException;
use App\Modules\Modules;
use Illuminate\Http\Request;

/** System → Plugins (only Super admin). */
class ModuleController extends Controller
{
    public function __construct(private Modules $modules, private Manager $manager) {}

    public function index()
    {
        $rows = collect($this->modules->all())->map(function ($m) {
            $have = $this->modules->installedVersion($m->name);
            return ['m' => $m, 'have' => $have, 'on' => $this->modules->enabled($m->name),
                'update' => $have !== null && version_compare($m->version, $have, '>'),
                'requires' => collect($m->requires)->keys()->map(fn ($n) => $this->modules->get($n)?->title ?? $n)->all(),
                'neededBy' => $this->manager->neededBy($m->name)];
        });
        return view('admin.modules', ['rows' => $rows, 'core' => config('core.version')]);
    }

    public function act(string $name, string $action)
    {
        try {
            $title = $this->modules->get($name)?->title ?? $name;
            if ($action === 'install') {
                $done = $this->manager->install($name);
                $msg = count($done) > 1 ? __('Installed: :list.', ['list' => collect($done)->map(fn ($n) => $this->modules->get($n)->title)->join(', ')]) : __(':name installed.', ['name' => $title]);
            } elseif ($action === 'enable') {
                $this->manager->enable($name);
                $msg = __(':name switched on.', ['name' => $title]);
            } elseif ($action === 'disable') {
                $this->manager->disable($name);
                $msg = __(':name switched off. Its data is kept.', ['name' => $title]);
            } else {
                $msg = $this->manager->update($name) ? __(':name updated.', ['name' => $title]) : __(':name is up to date.', ['name' => $title]);
            }
            return redirect('/modules')->with('ok', $msg);
        } catch (ModuleException $e) {
            return redirect('/modules')->withErrors(['module' => $e->getMessage()]);
        }
    }

    public function uninstall(Request $r, string $name)
    {
        try {
            $this->manager->uninstall($name, (string) $r->input('confirm'));
            return redirect('/modules')->with('ok', __(':name uninstalled. A backup was made first.', ['name' => $this->modules->get($name)?->title ?? $name]));
        } catch (ModuleException $e) {
            return redirect('/modules')->withErrors(['module' => $e->getMessage()]);
        }
    }
}
