<?php

namespace App\Admin;

/** Every permission of the system. Add a row here for each new module; routes check them with ->can(). */
class Perms
{
    /** @return array<string, array<string, array<string, string>>> area => row => [permission => label] */
    public static function groups(): array
    {
        return [
            'Workspace' => [
                'Projects' => ['projects.view' => 'View', 'projects.edit' => 'Edit', 'projects.create' => 'Add', 'projects.delete' => 'Delete'],
            ],
            'System' => ['Settings' => ['settings.edit' => 'Edit'], 'Users' => ['users.view' => 'View', 'users.manage' => 'Manage'], 'Roles' => ['roles.manage' => 'Manage'], 'Activity log' => ['activity.view' => 'View']],
        ];
    }

    /** @return string[] */
    public static function all(): array
    {
        static $all = null;
        return $all ??= collect(self::groups())->flatMap(fn ($rows) => collect($rows)->flatMap(fn ($p) => array_keys($p)))->values()->all();
    }
}
