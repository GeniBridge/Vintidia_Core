<?php

namespace App\Modules;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * The plugins found in modules/ and what they add to the core.
 * Every plugin's provider registers its connection points at boot; the core only shows those of plugins that are on.
 */
class Modules
{
    /** @var array<string, Manifest>|null */
    private ?array $found = null;

    /** @var array<string, object{version: string, enabled: bool}>|null */
    private ?array $state = null;

    /** Connection points, each entry tagged with its plugin. */
    private array $points = ['permissions' => [], 'menu' => [], 'groups' => [], 'kpis' => [], 'cards' => [], 'steps' => [], 'search' => [], 'actions' => [], 'roles' => []];

    /** @return array<string, Manifest> name => manifest, sorted by title */
    public function all(): array
    {
        if ($this->found === null) {
            $this->found = [];
            foreach (glob(base_path('modules/*/module.json')) ?: [] as $f) {
                if ($m = Manifest::read(dirname($f))) $this->found[$m->name] = $m;
            }
            uasort($this->found, fn ($a, $b) => strcasecmp($a->title, $b->title));
        }
        return $this->found;
    }

    public function get(string $name): ?Manifest { return $this->all()[$name] ?? null; }

    /** Installed plugins from the database (empty before the first migration). */
    public function state(): array
    {
        if ($this->state === null) {
            try {
                $this->state = Schema::hasTable('modules') ? DB::table('modules')->get()->keyBy('name')->map(fn ($r) => (object) ['version' => $r->version, 'enabled' => (bool) $r->enabled])->all() : [];
            } catch (\Throwable) {
                $this->state = [];
            }
        }
        return $this->state;
    }

    public function installed(string $name): bool { return isset($this->state()[$name]); }

    public function enabled(string $name): bool { return ($this->state()[$name]->enabled ?? false) && $this->get($name) !== null; }

    public function installedVersion(string $name): ?string { return $this->state()[$name]->version ?? null; }

    /** Read the state again after a change. */
    public function forget(): void { $this->state = null; }

    /* ---------- connection points (called by ModuleServiceProvider) ---------- */

    public function add(string $point, string $module, mixed $item): void { $this->points[$point][] = ['module' => $module, 'item' => $item]; }

    /** Items of one connection point, only from plugins that are on. */
    public function on(string $point): array
    {
        return array_values(array_map(fn ($e) => $e['item'], array_filter($this->points[$point], fn ($e) => $this->enabled($e['module']))));
    }

    /** Items of one plugin, whatever its state (used by install and uninstall). */
    public function of(string $point, string $module): array
    {
        return array_values(array_map(fn ($e) => $e['item'], array_filter($this->points[$point], fn ($e) => $e['module'] === $module)));
    }

    /** Permission codes of one plugin. @return string[] */
    public function permissionsOf(string $module): array
    {
        return collect($this->of('permissions', $module))->flatMap(fn ($g) => collect($g['rows'])->flatMap(fn ($p) => array_keys($p)))->values()->all();
    }

    /** Sidebar groups with their links, sorted; only groups with at least one link. */
    public function menu(): array
    {
        $labels = ['workspace' => ['Workspace', 10]];
        foreach ($this->on('groups') as $g) $labels[$g['key']] ??= [$g['label'], $g['order']];
        $groups = [];
        foreach ($this->on('menu') as $l) $groups[$l['group']][] = $l;
        $out = [];
        foreach ($groups as $key => $links) {
            usort($links, fn ($a, $b) => $a['order'] <=> $b['order']);
            $out[$key] = ['key' => $key, 'label' => $labels[$key][0] ?? ucfirst($key), 'order' => $labels[$key][1] ?? 50, 'links' => $links];
        }
        uasort($out, fn ($a, $b) => $a['order'] <=> $b['order']);
        return $out;
    }
}
