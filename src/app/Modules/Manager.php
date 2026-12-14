<?php

namespace App\Modules;

use App\Models\AdminLog;
use App\Models\Role;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

/** Install, switch on, switch off, update and uninstall plugins (docs/PLUGINS.md §3). */
class Manager
{
    public function __construct(private Modules $modules) {}

    private function manifest(string $name): Manifest
    {
        return $this->modules->get($name) ?? throw new ModuleException(__('Plugin :name not found.', ['name' => $name]));
    }

    /** Install the plugin and, first, the plugins it requires. @return string[] installed names, in order */
    public function install(string $name, array $chain = []): array
    {
        $m = $this->manifest($name);
        if ($this->modules->installed($name)) throw new ModuleException(__(':name is already installed.', ['name' => $m->title]));
        if (in_array($name, $chain, true)) throw new ModuleException(__('Plugins that require each other cannot be installed.'));
        if (! Manifest::satisfies(config('core.version'), $m->core)) throw new ModuleException(__(':name needs core :need; this is core :have.', ['name' => $m->title, 'need' => $m->core, 'have' => config('core.version')]));
        foreach ($m->conflicts as $c) if ($this->modules->installed($c)) throw new ModuleException(__(':name cannot be installed together with :other.', ['name' => $m->title, 'other' => $this->modules->get($c)?->title ?? $c]));

        $done = [];
        foreach ($m->requires as $req => $constraint) {
            $r = $this->modules->get($req) ?? throw new ModuleException(__(':name requires :other, which is not available.', ['name' => $m->title, 'other' => $req]));
            if (! $this->modules->installed($req)) $done = [...$done, ...$this->install($req, [...$chain, $name])];
            elseif (! $this->modules->enabled($req)) throw new ModuleException(__('Switch on :other first.', ['other' => $r->title]));
            if (! Manifest::satisfies($this->modules->installedVersion($req), $constraint)) throw new ModuleException(__(':name requires :other :need.', ['name' => $m->title, 'other' => $r->title, 'need' => $constraint]));
        }

        $this->migrate($m);
        DB::table('modules')->insert(['name' => $name, 'version' => $m->version, 'enabled' => true, 'created_at' => now(), 'updated_at' => now()]);
        $this->modules->forget();

        // suggested permissions for roles that already exist (Manager, Viewer…)
        foreach ($this->modules->of('roles', $name) as $byRole) foreach ($byRole as $role => $perms) {
            if ($r = Role::where('name', $role)->where('is_super', false)->first()) $r->forceFill(['permissions' => array_values(array_unique([...$r->permissions ?? [], ...$perms]))])->save();
        }
        AdminLog::add('Installed plugin', $m->title, 'v'.$m->version);
        return [...$done, $name];
    }

    public function enable(string $name): void
    {
        $m = $this->manifest($name);
        if (! $this->modules->installed($name)) throw new ModuleException(__(':name is not installed.', ['name' => $m->title]));
        foreach (array_keys($m->requires) as $req) if (! $this->modules->enabled($req)) throw new ModuleException(__('Switch on :other first.', ['other' => $this->modules->get($req)?->title ?? $req]));
        $this->setEnabled($name, true);
        AdminLog::add('Switched on plugin', $m->title);
    }

    /** Off: menu, pages, permissions, tiles and search disappear; tables and role permissions are kept. */
    public function disable(string $name): void
    {
        $m = $this->manifest($name);
        if (! $this->modules->installed($name)) throw new ModuleException(__(':name is not installed.', ['name' => $m->title]));
        if ($users = $this->neededBy($name, onlyEnabled: true)) throw new ModuleException(__(':name is needed by :others. Switch those off first.', ['name' => $m->title, 'others' => implode(', ', $users)]));
        $this->setEnabled($name, false);
        AdminLog::add('Switched off plugin', $m->title);
    }

    /** Run the new migrations of a plugin whose files are newer than the installed version (backup first). False when already up to date. $same: also when the version is the same (Developer mode). */
    public function update(string $name, bool $same = false): bool
    {
        $m = $this->manifest($name);
        $have = $this->modules->installedVersion($name) ?? throw new ModuleException(__(':name is not installed.', ['name' => $m->title]));
        if (! version_compare($m->version, $have, '>') && ! ($same && config('core.dev'))) return false;
        if (! Manifest::satisfies(config('core.version'), $m->core)) throw new ModuleException(__(':name needs core :need; this is core :have.', ['name' => $m->title, 'need' => $m->core, 'have' => config('core.version')]));
        $this->backup("update-$name");
        $this->migrate($m);
        DB::table('modules')->where('name', $name)->update(['version' => $m->version, 'updated_at' => now()]);
        $this->modules->forget();
        AdminLog::add('Updated plugin', $m->title, "v$have → v{$m->version}");
        return true;
    }

    /** Deletes the plugin's tables and permissions after a backup. $confirm must be the plugin name. @return string|null backup file */
    public function uninstall(string $name, string $confirm): ?string
    {
        $m = $this->manifest($name);
        if (! $this->modules->installed($name)) throw new ModuleException(__(':name is not installed.', ['name' => $m->title]));
        if (trim($confirm) !== $name) throw new ModuleException(__('Type :name to confirm.', ['name' => $name]));
        if ($users = $this->neededBy($name)) throw new ModuleException(__(':name is needed by :others. Uninstall those first.', ['name' => $m->title, 'others' => implode(', ', $users)]));

        $backup = $this->backup("uninstall-$name");
        if (is_dir($m->migrations())) Artisan::call('migrate:reset', ['--path' => $m->migrations(), '--realpath' => true, '--force' => true]);
        $perms = $this->modules->permissionsOf($name);
        foreach (Role::all() as $r) if (array_intersect($r->permissions ?? [], $perms)) $r->forceFill(['permissions' => array_values(array_diff($r->permissions, $perms))])->save();
        DB::table('modules')->where('name', $name)->delete();
        foreach (['connections', 'connection_calls', 'connection_events'] as $t) DB::table($t)->where('plugin', $name)->delete();
        $this->modules->forget();
        AdminLog::add('Uninstalled plugin', $m->title, $backup ? 'backup '.basename($backup) : '');
        return $backup;
    }

    /** Developer mode: deletes the plugin's data and installs it again; its connection settings are kept. */
    public function startAgain(string $name): void
    {
        if (! config('core.dev')) throw new ModuleException(__('Only in Developer mode.'));
        $keep = DB::table('connections')->where('plugin', $name)->get();
        $this->uninstall($name, $name);
        $this->install($name);
        foreach ($keep as $c) DB::table('connections')->insert((array) $c);
    }

    /** Titles of installed plugins that require this one. @return string[] */
    public function neededBy(string $name, bool $onlyEnabled = false): array
    {
        $out = [];
        foreach ($this->modules->all() as $other) {
            if ($other->name === $name || ! array_key_exists($name, $other->requires)) continue;
            if ($onlyEnabled ? $this->modules->enabled($other->name) : $this->modules->installed($other->name)) $out[] = $other->title;
        }
        return $out;
    }

    /** Consistent copy of the SQLite database in <data>/backups (none for an in-memory database). */
    public function backup(string $why): ?string
    {
        $db = DB::connection();
        if ($db->getDriverName() !== 'sqlite' || ($file = $db->getDatabaseName()) === ':memory:' || ! is_file($file)) return null;
        $dir = dirname($file).'/backups';
        if (! is_dir($dir)) mkdir($dir, 0750, true);
        $to = $dir.'/database-'.now()->format('Ymd-His').'-'.preg_replace('/[^a-z0-9_-]/', '', $why).'.sqlite';
        $db->statement('VACUUM INTO ?', [$to]);
        @chmod($to, 0640);
        return $to;
    }

    private function migrate(Manifest $m): void
    {
        if (is_dir($m->migrations())) Artisan::call('migrate', ['--path' => $m->migrations(), '--realpath' => true, '--force' => true]);
    }

    private function setEnabled(string $name, bool $on): void
    {
        DB::table('modules')->where('name', $name)->update(['enabled' => $on, 'updated_at' => now()]);
        $this->modules->forget();
    }
}
