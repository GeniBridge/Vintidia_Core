<?php

use App\Models\Setting;

/** A stored setting (dot path), e.g. setting('general.name'). */
function setting(string $path, mixed $default = null): mixed
{
    return data_get(Setting::all()->pluck('value', 'key')->all(), $path, $default);
}

/** A name stored per language (['en' => …, 'ar' => …, 'it' => …]) in the user's language, English when missing. */
function local_name(?array $name, string $fallback = ''): string
{
    return ($name[app()->getLocale()] ?? '') ?: (($name['en'] ?? '') ?: $fallback);
}
