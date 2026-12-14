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
    private array $points = ['permissions' => [], 'menu' => [], 'groups' => [], 'kpis' => [], 'cards' => [], 'steps' => [], 'search' => [], 'actions' => [], 'roles' => [], 'webhooks' => [], 'events' => []];

    /**
     * Plugins found: those that come with the code (modules/) and those uploaded as .zip (config core.plugins_path).
     * A plugin that comes with the code wins over an uploaded one with the same name.
     * @return array<string, Manifest> name => manifest, sorted by title
     */
    public function all(): array
    {
        if ($this->found === null) {
            $this->found = [];
            foreach (array_filter([base_path('modules'), self::devDir(), self::uploadsDir()]) as $i => $dir) {
                foreach (glob($dir.'/*/module.json') ?: [] as $f) {
                    if (($m = Manifest::read(dirname($f))) && ! isset($this->found[$m->name])) {
                        if ($i > 0) self::autoload(basename(dirname($f)), dirname($f));
                        $this->found[$m->name] = $m;
                    }
                }
            }
            uasort($this->found, fn ($a, $b) => strcasecmp($a->title, $b->title));
        }
        return $this->found;
    }

    /** Folder of plugins being written (Developer mode only). */
    public static function devDir(): ?string { return config('core.dev') && config('core.dev_plugins_path') ? rtrim((string) config('core.dev_plugins_path'), '/') : null; }

    /** Folder of the plugins uploaded as .zip. */
    public static function uploadsDir(): string { return rtrim((string) config('core.plugins_path'), '/'); }

    /** True when the plugin was uploaded (its files can be deleted from System → Plugins). */
    public function uploaded(string $name): bool
    {
        $m = $this->get($name);
        return $m !== null && str_starts_with($m->path.'/', self::uploadsDir().'/');
    }

    /** Find the plugins again (after an upload). */
    public function forgetFound(): void { $this->found = null; }

    /** Classes Modules\<Folder>\… of an uploaded plugin are loaded from its folder. */
    public static function autoload(string $folder, string $dir): void
    {
        foreach (\Composer\Autoload\ClassLoader::getRegisteredLoaders() as $loader) { $loader->addPsr4("Modules\\$folder\\", $dir.'/'); return; }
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

    /** The core's own sidebar groups and links: group => [label, order, links [label, url, icon, permission, order], icon]. */
    public const CORE_MENU = [
        'users' => ['Users', 900, [['Users', '/users', 'users', 'users.view', 10], ['Roles & permissions', '/roles', 'shield-lock', 'roles.manage', 20]], 'users'],
        'tools' => ['Tools', 910, [['Activity log', '/activity', 'history', 'activity.view', 10], ['Plugins', '/modules', 'puzzle', 'modules.manage', 20], ['Connected plugins', '/plugins', 'code', 'apps.develop', 25], ['Connections', '/connections', 'plug-connected', 'connections.manage', 30], ['Developer', '/developer', 'code', 'modules.manage', 40]], 'tool'],
        'settings' => ['Settings', 920, [['General', '/settings', 'settings', 'settings.edit', 10], ['Languages', '/languages', 'language', 'languages.manage', 20]], 'settings'],
    ];

    /**
     * The sidebar for one person: ['top' => items, 'groups' => [key, label, items]], only what they may open.
     * An item is a link ['type' => 'link', label, url, icon, active] or a plugin's sub menu ['type' => 'sub', key, label, icon, links, active].
     * $path is the current page (without the first slash): the link whose address matches it best is active.
     */
    public function menu(\Illuminate\Contracts\Auth\Access\Authorizable $user, string $path = ''): array
    {
        $link = fn (array $l) => ['type' => 'link', 'label' => $l['label'], 'url' => $l['url'], 'icon' => $l['icon'], 'order' => $l['order'], 'active' => false];
        $groups = [];
        foreach (self::CORE_MENU as $key => [$label, $order, $links, $icon]) {
            $groups[$key] = ['key' => $key, 'label' => $label, 'icon' => $icon, 'order' => $order, 'items' => []];
            foreach ($links as [$l, $u, $i, $can, $o]) if ($user->can($can) && ($u !== '/developer' || config('core.dev'))) $groups[$key]['items'][] = $link(['label' => $l, 'url' => $u, 'icon' => $i, 'order' => $o]);
        }
        foreach ($this->points['groups'] as $e) if ($this->enabled($e['module'])) $groups[$e['item']['key']] ??= ['key' => $e['item']['key'], 'label' => $e['item']['label'], 'icon' => $e['item']['icon'], 'order' => $e['item']['order'], 'items' => []];

        // each plugin's own menu, and its links in other groups
        $own = [];
        foreach ($this->points['menu'] as $e) {
            $l = $e['item'];
            if (! $this->enabled($e['module']) || ! $user->can($l['can'])) continue;
            if (in_array($l['group'], ['own', 'workspace'], true) || ! isset($groups[$l['group']])) $own[$e['module']][] = $l;
            else $groups[$l['group']]['items'][] = $link($l);
        }
        $top = [];
        foreach ($own as $module => $links) {
            usort($links, fn ($a, $b) => $a['order'] <=> $b['order']);
            $m = $this->get($module);
            $place = in_array($m->menu['place'] ?? 'top', ['users', 'tools', 'settings'], true) ? $m->menu['place'] : 'top';
            $order = (int) ($m->menu['order'] ?? ($place === 'top' ? 50 : 100));
            $item = count($links) === 1
                ? ['type' => 'link', 'label' => $m->title, 'url' => $links[0]['url'], 'icon' => $m->icon, 'order' => $order, 'active' => false]
                : ['type' => 'sub', 'key' => $module, 'label' => $m->title, 'icon' => $m->icon, 'order' => $order, 'active' => false, 'links' => array_map($link, $links)];
            if ($place === 'top') $top[] = $item; else $groups[$place]['items'][] = $item;
        }

        // connected plugins: one item each, with the pages they put in the menu
        if ($user instanceof \App\Models\User && Schema::hasTable('apps')) foreach (\App\Apps\ConnectedPlugin::where('enabled', true)->whereNotNull('manifest')->orderBy('name')->get() as $a) {
            if (! $a->canUse($user) || ! ($pages = $a->menuPages())) continue;
            $name = \App\Apps\ConnectedPlugin::text($a->manifest['name'] ?? $a->name, 40);
            $links = array_map(fn ($p, $i) => $link(['label' => $p['title'], 'url' => "/apps/{$a->handle}/{$p['key']}", 'icon' => 'code', 'order' => $i]), $pages, array_keys($pages));
            $top[] = count($links) === 1 ? ['label' => $name, 'order' => 60] + $links[0] : ['type' => 'sub', 'key' => 'app-'.$a->handle, 'label' => $name, 'icon' => 'code', 'order' => 60, 'active' => false, 'links' => $links];
        }

        // the active link: the longest address that is the page or a parent of it
        $here = '/'.trim($path, '/');
        $best = '';
        $walk = function (array $items) use (&$walk, &$best, $here) {
            foreach ($items as $it) {
                if ($it['type'] === 'sub') { $walk($it['links']); continue; }
                if (($here === $it['url'] || str_starts_with($here, rtrim($it['url'], '/').'/')) && strlen($it['url']) > strlen($best)) $best = $it['url'];
            }
        };
        $walk($top); foreach ($groups as $g) $walk($g['items']);
        $mark = function (array $items) use (&$mark, $best) {
            foreach ($items as &$it) {
                if ($it['type'] === 'sub') { $it['links'] = $mark($it['links']); $it['active'] = in_array(true, array_column($it['links'], 'active'), true); }
                else $it['active'] = $best !== '' && $it['url'] === $best;
            }
            usort($items, fn ($a, $b) => $a['order'] <=> $b['order']);
            return $items;
        };
        $groups = array_filter(array_map(fn ($g) => ['items' => $mark($g['items'])] + $g, $groups), fn ($g) => $g['items'] !== []);
        uasort($groups, fn ($a, $b) => $a['order'] <=> $b['order']);
        return ['top' => $mark($top), 'groups' => array_values($groups)];
    }
}
