<?php

namespace App\Admin;

/** Every permission of the system: those of the plugins that are on, then the core's. Routes check them with ->can(). */
class Perms
{
    /** @return array<string, array<string, array<string, string>>> area => row => [permission => label] */
    public static function groups(): array
    {
        $groups = [];
        foreach (app(\App\Modules\Modules::class)->on('permissions') as $g) $groups[$g['area']] = ($groups[$g['area']] ?? []) + $g['rows'];
        // each connected plugin is one permission; writing them is possible only in Developer mode
        if (\Illuminate\Support\Facades\Schema::hasTable('apps')) foreach (\App\Apps\ConnectedPlugin::where('enabled', true)->where('review', 'approved')->orderBy('name')->get() as $a) $groups['Connected plugins'][$a->name] = [$a->permission() => 'Use'];
        if (config('core.dev')) $groups['Connected plugins']['New plugins'] = ['apps.develop' => 'Write and test'];
        return $groups + [
            'System' => ['Settings' => ['settings.edit' => 'Edit'], 'Users' => ['users.view' => 'View', 'users.manage' => 'Manage'], 'Roles' => ['roles.manage' => 'Manage'], 'Languages' => ['languages.manage' => 'Manage'], 'Activity log' => ['activity.view' => 'View']],
        ];
    }

    /** @return string[] */
    public static function all(): array
    {
        return collect(self::groups())->flatMap(fn ($rows) => collect($rows)->flatMap(fn ($p) => array_keys($p)))->values()->all();
    }
}
