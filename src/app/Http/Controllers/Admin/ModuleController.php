<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Modules\Manager;
use App\Modules\ModuleException;
use App\Modules\Modules;
use App\Modules\PluginInspector;
use App\Modules\PluginInstaller;
use App\Modules\VirusScanner;
use App\Models\AdminLog;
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
                'neededBy' => $this->manager->neededBy($m->name), 'uploaded' => $this->modules->uploaded($m->name), 'draft' => ! empty(setting('drafts', [])[$m->name]), 'dev' => Modules::devDir() && str_starts_with($m->path.'/', Modules::devDir().'/')];
        });
        return view('admin.modules', ['rows' => $rows, 'core' => config('core.version'), 'scanner' => app(VirusScanner::class)->available(), 'maxMb' => config('core.plugin_max_mb')]);
    }

    /** Upload a plugin .zip: every check runs; any failed check stops it and deletes the upload. */
    public function upload(Request $r, PluginInspector $inspector)
    {
        $r->validate(['plugin' => ['required', 'file', 'max:'.(config('core.plugin_max_mb') * 1024)]], ['plugin.max' => __('The file is too big; the limit is :max MB.', ['max' => config('core.plugin_max_mb')])]);
        $file = $r->file('plugin');
        $report = $inspector->inspect($file->getRealPath(), $file->getClientOriginalName());
        @unlink($file->getRealPath());
        if (! $report['ok']) AdminLog::add('Rejected plugin upload', mb_substr($file->getClientOriginalName(), 0, 120), count(array_filter($report['checks'], fn ($c) => $c['ok'] === false)).' failed checks');
        return view('admin.module-check', ['report' => $report, 'file' => $file->getClientOriginalName()]);
    }

    public function installUpload(Request $r, PluginInstaller $installer)
    {
        try {
            $x = $installer->install((string) $r->input('token'));
            return redirect('/modules')->with('ok', $x['action'] === 'update' ? __(':name updated.', ['name' => $x['title']]) : __(':name installed.', ['name' => $x['title']]));
        } catch (ModuleException $e) {
            return redirect('/modules')->withErrors(['module' => $e->getMessage()]);
        }
    }

    public function discardUpload(Request $r, PluginInstaller $installer)
    {
        $installer->discard((string) $r->input('token'));
        return redirect('/modules')->with('ok', __('The upload was deleted.'));
    }

    public function deleteFiles(string $name, PluginInstaller $installer)
    {
        try {
            return redirect('/modules')->with('ok', __('The files of :name were deleted.', ['name' => $installer->deleteFiles($name)]));
        } catch (ModuleException $e) {
            return redirect('/modules')->withErrors(['module' => $e->getMessage()]);
        }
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
