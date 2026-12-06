<?php

namespace App\Admin;

/** Every permission of the center. */
class Perms
{
    /** @return array<string, array<string, array<string, string>>> area => row => [permission => label] */
    public static function groups(): array
    {
        return [
            'Company' => [
                'Projects' => ['projects.view' => 'View', 'projects.edit' => 'Edit', 'projects.create' => 'Add', 'projects.delete' => 'Delete', 'projects.markets' => 'Country settings'],
                'Countries' => ['countries.view' => 'View', 'countries.edit' => 'Edit', 'countries.create' => 'Add', 'countries.delete' => 'Delete'],
                'Country details' => ['countries.tax' => 'Tax', 'countries.payments' => 'Payment methods', 'countries.company' => 'Company details'],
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
