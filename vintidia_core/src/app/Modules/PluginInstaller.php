<?php

namespace App\Modules;

use App\Models\AdminLog;
use Illuminate\Support\Facades\File;

/**
 * Installs a plugin that passed every check of PluginInspector (staged under a one-hour token),
 * and deletes the files of an uploaded plugin that is not installed. If installing fails, the files are put back.
 */
class PluginInstaller
{
    public function __construct(private Modules $modules, private Manager $manager) {}

    /** @return array{name: string, title: string, action: string} */
    public function install(string $token): array
    {
        if (! preg_match('/^[A-Za-z0-9]{40}$/', $token)) throw new ModuleException(__('This upload is not valid. Upload the plugin again.'));
        $stage = PluginInspector::stagingDir()."/$token";
        $report = is_file("$stage/report.json") ? json_decode((string) file_get_contents("$stage/report.json"), true) : null;
        if (! is_array($report) || ($report['at'] ?? 0) < time() - 3600 || ! is_dir("$stage/{$report['folder']}")) {
            File::deleteDirectory($stage);
            throw new ModuleException(__('This upload has expired. Upload the plugin again.'));
        }
        $folder = $report['folder']; $name = $report['name'];
        $target = Modules::uploadsDir()."/$folder";
        $old = null;

        try {
            File::ensureDirectoryExists(Modules::uploadsDir(), 0750);
            if (is_dir($target)) {
                // keep the previous files until the update has worked
                $old = Modules::uploadsDir()."/.previous-$folder-".time();
                File::moveDirectory($target, $old);
            }
            File::moveDirectory("$stage/$folder", $target);
            if (function_exists('opcache_invalidate')) foreach (File::allFiles($target) as $f) if ($f->getExtension() === 'php') @opcache_invalidate($f->getPathname(), true);

            Modules::autoload($folder, $target);
            $this->modules->forgetFound();
            $m = $this->modules->get($name) ?? throw new ModuleException(__('Plugin :name not found.', ['name' => $name]));

            if ($report['action'] === 'update' && $this->modules->installed($name)) {
                $this->manager->update($name, same: true);
            } else {
                // its provider was not loaded when this request started
                if (class_exists($m->provider) && ! app()->getProvider($m->provider)) app()->register((new ($m->provider)(app()))->setManifest($m));
                $this->manager->install($name);
            }
            if ($old) File::deleteDirectory($old);
            $drafts = (array) setting('drafts', []);
            if (! empty($report['draft'])) $drafts[$name] = true; else unset($drafts[$name]);
            \App\Models\Setting::put('drafts', $drafts);
            $this->refreshRoutes();
            AdminLog::add(! empty($report['draft']) ? 'Uploaded draft plugin' : 'Uploaded plugin', $m->title, 'v'.$m->version);
            return ['name' => $name, 'title' => $m->title, 'action' => $report['action']];
        } catch (\Throwable $e) {
            // put everything back as it was
            File::deleteDirectory($target);
            if ($old) File::moveDirectory($old, $target);
            $this->modules->forgetFound();
            throw $e instanceof ModuleException ? $e : new ModuleException(__('The plugin could not be installed: :error', ['error' => $e->getMessage()]));
        } finally {
            File::deleteDirectory($stage);
        }
    }

    /** Deletes the files of an uploaded plugin that is not installed. */
    public function deleteFiles(string $name): string
    {
        $m = $this->modules->get($name) ?? throw new ModuleException(__('Plugin :name not found.', ['name' => $name]));
        if (! $this->modules->uploaded($name)) throw new ModuleException(__(':name comes with the system; its files cannot be deleted here.', ['name' => $m->title]));
        if ($this->modules->installed($name)) throw new ModuleException(__('Uninstall :name first.', ['name' => $m->title]));
        File::deleteDirectory($m->path);
        $this->modules->forgetFound();
        $this->refreshRoutes();
        AdminLog::add('Deleted plugin files', $m->title, 'v'.$m->version);
        return $m->title;
    }

    /** Pages are cached in production (route:cache at start): rebuild the cache so the plugin's pages appear or go at once. */
    private function refreshRoutes(): void
    {
        if (! app()->routesAreCached()) return;
        \Illuminate\Support\Facades\Artisan::call('route:cache');
        if (function_exists('opcache_invalidate')) @opcache_invalidate(app()->getCachedRoutesPath(), true);
    }

    /** Throws away a staged upload that the person does not want to install. */
    public function discard(string $token): void
    {
        if (preg_match('/^[A-Za-z0-9]{40}$/', $token)) File::deleteDirectory(PluginInspector::stagingDir()."/$token");
    }
}
