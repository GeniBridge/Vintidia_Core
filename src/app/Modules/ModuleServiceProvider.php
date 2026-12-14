<?php

namespace App\Modules;

use App\Http\Middleware\AdminAccount;
use App\Http\Middleware\ApiKeyAuth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

/**
 * Base class for every plugin's provider. boot() runs for every plugin found;
 * the core shows what it adds only while the plugin is on, and its pages answer 404 while it is off.
 */
abstract class ModuleServiceProvider extends ServiceProvider
{
    protected Manifest $manifest;

    public function setManifest(Manifest $m): static { $this->manifest = $m; return $this; }

    protected function name(): string { return $this->manifest->name; }

    private function modules(): Modules { return $this->app->make(Modules::class); }

    /* ---------- files ---------- */

    /** Signed-in pages of the plugin; each route still needs its own ->can('plugin.permission'). */
    protected function routes(string $file): void
    {
        if ($this->app->routesAreCached()) return;
        Route::middleware(['web', 'auth', 'auth.session', AdminAccount::class, 'module:'.$this->name()])->group($file);
    }

    /** Addresses for other systems, under /api/v1: an API key is needed, and each route names its permission with ->middleware('scope:plugin.permission'). */
    protected function api(string $file): void
    {
        if ($this->app->routesAreCached()) return;
        Route::prefix('api/v1')->middleware([ApiKeyAuth::class, 'module:'.$this->name()])->group($file);
    }

    /** Runs when another system sends a message for this connection; its signature is already checked. $do(App\Sdk\Event $event). */
    protected function webhook(string $key, \Closure $do): void { $this->modules()->add('webhooks', $this->name(), compact('key', 'do')); }

    /** An event connected plugins can listen to; $can is the permission they need. Send it with App\Apps\Events::fire('project.created', [...]). */
    protected function event(string $name, string $can): void { $this->modules()->add('events', $this->name(), compact('name', 'can')); }

    /** Views used as view('projects::index'). */
    protected function views(string $dir): void { $this->loadViewsFrom($dir, $this->name()); }

    /** lang/ar.json, lang/it.json of the plugin. */
    protected function translations(string $dir): void { $this->loadJsonTranslationsFrom($dir); }

    /* ---------- connection points ---------- */

    /** @param array<string, array<string, string>> $rows row label => [permission => label] */
    protected function permissions(string $area, array $rows): void { $this->modules()->add('permissions', $this->name(), ['area' => $area, 'rows' => $rows]); }

    /**
     * A sidebar link. $group "own" puts it in the plugin's own menu (one link: a single item; more: a sub menu
     * named and drawn with the plugin's title and icon; module.json "menu.place" says where that menu goes).
     * "users", "tools" or "settings" add it to that core group (for example the plugin's settings page);
     * another key needs menuGroup().
     */
    protected function menu(string $group, string $label, string $url, string $icon, string $can, int $order = 50): void
    {
        $this->modules()->add('menu', $this->name(), compact('group', 'label', 'url', 'icon', 'can', 'order'));
    }

    protected function menuGroup(string $key, string $label, int $order = 50, string $icon = 'category'): void { $this->modules()->add('groups', $this->name(), compact('key', 'label', 'order', 'icon')); }

    /** Dashboard number tile. $value returns [value, new in last 30 days or null, note]. */
    protected function kpi(string $label, string $icon, string $url, string $can, \Closure $value, int $order = 50): void
    {
        $this->modules()->add('kpis', $this->name(), compact('label', 'icon', 'url', 'can', 'value', 'order'));
    }

    /**
     * Dashboard card: a view of the plugin, in the main column or the side column (where it starts; each person can move or hide it).
     * $title names the card in "Customize the dashboard".
     */
    protected function card(string $view, string $can, \Closure $data, string $column = 'main', int $order = 50, ?string $title = null): void
    {
        $id = $view;
        $title ??= \Illuminate\Support\Str::headline(\Illuminate\Support\Str::afterLast($view, '.'));
        $this->modules()->add('cards', $this->name(), compact('id', 'title', 'view', 'can', 'data', 'column', 'order'));
    }

    /** "Get set up" step on the dashboard. */
    protected function step(string $title, string $hint, \Closure $done, string $url, string $can): void
    {
        $this->modules()->add('steps', $this->name(), compact('title', 'hint', 'done', 'url', 'can'));
    }

    /** Button at the top of the dashboard. */
    protected function action(string $label, string $url, string $icon, string $can): void { $this->modules()->add('actions', $this->name(), compact('label', 'url', 'icon', 'can')); }

    /** Search results group. $find(string $like) returns a list of ['title', 'sub', 'url']. */
    protected function search(string $title, string $icon, string $can, \Closure $find): void { $this->modules()->add('search', $this->name(), compact('title', 'icon', 'can', 'find')); }

    /** Permissions given to existing roles with these names when the plugin is installed. */
    protected function roleDefaults(array $byRole): void { $this->modules()->add('roles', $this->name(), $byRole); }
}
