<?php

namespace App\Admin;

/** Tabler icons (MIT) copied to resources/svg. */
class Svg
{
    private static array $memo = [];

    public static function get(string $name): string
    {
        return self::$memo[$name] ??= is_file($f = resource_path("svg/$name.svg")) ? preg_replace('/<svg[^>]*>/', '<svg class="ti" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">', trim(preg_replace('/<!--.*?-->/s', '', file_get_contents($f)))) : '';
    }
}
