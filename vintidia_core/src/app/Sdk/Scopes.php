<?php

namespace App\Sdk;

use App\Admin\Perms;

/** Permissions that plugins really offer through the API (named by a route with "scope:…"). */
class Scopes
{
    /** @return array<string, array<string, string>> row label => [permission => label] */
    public static function rows(): array
    {
        $used = collect(app('router')->getRoutes()->getRoutes())->filter(fn ($x) => str_starts_with($x->uri(), 'api/v1/'))->flatMap(fn ($x) => $x->gatherMiddleware())
            ->filter(fn ($m) => is_string($m) && str_starts_with($m, 'scope:'))->flatMap(fn ($m) => explode(',', substr($m, 6)))->unique()->all();
        $out = [];
        foreach (Perms::groups() as $rows) foreach ($rows as $row => $perms) if ($p = array_intersect_key($perms, array_flip($used))) $out[$row] = $p;
        return $out;
    }

    /** @return array<string, string> permission => "Projects: View" */
    public static function offered(): array
    {
        $out = [];
        foreach (self::rows() as $row => $perms) foreach ($perms as $p => $l) $out[$p] = __($row).': '.__($l);
        return $out;
    }
}
