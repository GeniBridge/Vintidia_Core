<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Manager;
use App\Modules\ModuleException;
use App\Modules\Modules;
use App\Modules\PluginInspector;
use App\Support\DevErrors;

/** Tools → Developer: only in Developer mode, only Super admin. */
class DeveloperController extends Controller
{
    public function __construct(private Modules $modules, private Manager $manager) {}

    public function index()
    {
        return view('admin.developer', ['rows' => collect($this->modules->all())->map(fn ($m) => ['m' => $m, 'on' => $this->modules->enabled($m->name), 'have' => $this->modules->installedVersion($m->name),
            'from' => Modules::devDir() && str_starts_with($m->path.'/', Modules::devDir().'/') ? 'Your folder' : ($this->modules->uploaded($m->name) ? 'Uploaded' : 'Comes with the system')]), 'errors_' => DevErrors::all(), 'folder' => Modules::devDir()]);
    }

    /** Every publishing check; nothing is installed. */
    public function check(string $name, PluginInspector $inspector)
    {
        $m = $this->modules->get($name) ?? abort(404);
        return view('admin.module-check', ['report' => $inspector->inspectFolder($m->path), 'file' => basename($m->path), 'only' => true]);
    }

    public function reload(string $name) { return $this->run(fn () => $this->manager->update($name, same: true), __('New tables and changes were applied.')); }

    public function again(string $name) { return $this->run(fn () => $this->manager->startAgain($name), __('The plugin was installed again with empty tables.')); }

    public function clearErrors() { DevErrors::clear(); return redirect('/developer'); }

    private function run(\Closure $do, string $ok)
    {
        try { $do(); return redirect('/developer')->with('ok', $ok); }
        catch (ModuleException $e) { return redirect('/developer')->withErrors(['module' => $e->getMessage()]); }
    }
}
