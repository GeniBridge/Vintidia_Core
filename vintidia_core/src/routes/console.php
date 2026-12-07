<?php

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use App\Modules\Manager;
use App\Modules\ModuleException;
use App\Modules\Modules;
use Illuminate\Support\Str;

Artisan::command('admin:create {email} {--file=}', function (string $email) {
    $pw = Str::password(20, symbols: false);
    $user = User::updateOrCreate(['email' => $email], ['name' => 'Administrator', 'password' => $pw, 'is_active' => true]);
    $user->roles()->syncWithoutDetaching([Role::where('is_super', true)->value('id')]);
    file_put_contents($this->option('file'), $pw."\n");
    $this->info('Admin saved; password written to the file.');
})->purpose('Create or reset a super administrator');

/* ---------- plugins (docs/PLUGINS.md) ---------- */

$plugin = function (callable $do) {
    try {
        $do(app(Manager::class), app(Modules::class));
        return 0;
    } catch (ModuleException $e) {
        $this->error($e->getMessage());
        return 1;
    }
};

Artisan::command('module:list', function () {
    $mods = app(Modules::class);
    $this->table(['Name', 'Title', 'Available', 'Installed', 'State', 'Requires'], collect($mods->all())->map(fn ($m) => [
        $m->name, $m->title, $m->version, $mods->installedVersion($m->name) ?? '—',
        ! $mods->installed($m->name) ? 'not installed' : ($mods->enabled($m->name) ? 'on' : 'off'), implode(', ', array_keys($m->requires)) ?: '—',
    ])->values()->all());
    $this->line('Core '.config('core.version'));
})->purpose('List plugins and their state');

Artisan::command('module:install {name}', function (string $name) use ($plugin) {
    return $plugin->call($this, fn ($mgr) => $this->info('Installed: '.implode(', ', $mgr->install($name))));
})->purpose('Install a plugin and the plugins it requires');

Artisan::command('module:enable {name}', function (string $name) use ($plugin) {
    return $plugin->call($this, fn ($mgr) => [$mgr->enable($name), $this->info("$name switched on")]);
})->purpose('Switch a plugin on');

Artisan::command('module:disable {name}', function (string $name) use ($plugin) {
    return $plugin->call($this, fn ($mgr) => [$mgr->disable($name), $this->info("$name switched off (data kept)")]);
})->purpose('Switch a plugin off; its data is kept');

Artisan::command('module:update {name?}', function (?string $name = null) use ($plugin) {
    return $plugin->call($this, function ($mgr, $mods) use ($name) {
        foreach ($name ? [$name] : array_keys($mods->state()) as $n) {
            if (! $mods->get($n)) { $this->warn("$n is installed but its folder is missing"); continue; }
            $this->line($mgr->update($n) ? "$n updated to ".$mods->get($n)->version : "$n is up to date");
        }
    });
})->purpose('Run new migrations of installed plugins (backup first)');

Artisan::command('module:uninstall {name} {--force : do not ask (still makes a backup)}', function (string $name) use ($plugin) {
    $typed = $this->option('force') ? $name : (string) $this->ask("This deletes the tables and data of $name. Type $name to confirm");
    return $plugin->call($this, fn ($mgr) => $this->info("$name uninstalled. Backup: ".($mgr->uninstall($name, $typed) ?? 'none (no database file)')));
})->purpose('Uninstall a plugin: backup, delete its tables, remove its permissions');

Artisan::command('module:make {name : plural, in PascalCase, e.g. Customers}', function (string $name) {
    if (! preg_match('/^[A-Z][A-Za-z]{2,30}$/', $name)) { $this->error('Use letters only, starting with a capital: Customers'); return 1; }
    $from = base_path('modules/Projects'); $to = base_path("modules/$name");
    if (! is_dir($from)) { $this->error('The template plugin modules/Projects is missing'); return 1; }
    if (file_exists($to)) { $this->error("modules/$name already exists"); return 1; }
    $one = Str::singular($name);
    $map = ['Projects' => $name, 'projects' => Str::lower($name), 'Project' => $one, 'project' => Str::lower($one)];
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($from, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        $rel = strtr(substr($f->getPathname(), strlen($from) + 1), $map);
        if (str_starts_with($rel, 'lang/') || $rel === 'CHANGELOG.md') continue;
        $rel = preg_replace('#^(database/migrations/)\d{4}_\d{2}_\d{2}_\d{6}_#', '${1}'.now()->format('Y_m_d_His').'_', $rel);
        @mkdir(dirname("$to/$rel"), 0755, true);
        file_put_contents("$to/$rel", strtr(file_get_contents($f->getPathname()), $map));
    }
    @mkdir("$to/lang", 0755, true);
    foreach (['ar', 'it'] as $l) file_put_contents("$to/lang/$l.json", "{}\n");
    $json = json_decode(file_get_contents("$to/module.json"), true);
    file_put_contents("$to/module.json", json_encode(['version' => '0.1.0', 'description' => ''] + $json, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES)."\n");
    file_put_contents("$to/CHANGELOG.md", "# $name plugin\n\n## 0.1.0\n- Created from the Projects template.\n");
    $this->info("Created modules/$name. Next: composer dump-autoload, edit module.json, the migration, model, views and translations, then php artisan module:install ".Str::lower($name));
    return 0;
})->purpose('Create a new plugin from the Projects template');
