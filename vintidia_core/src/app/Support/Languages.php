<?php

namespace App\Support;

use App\Models\Setting;

/**
 * Interface languages. English, Arabic and Italian come with the code (lang/*.json and each plugin's lang/).
 * Other languages are added per installation from System → Languages; their texts live in
 * config('core.lang_path')/<code>.json, and any text not translated yet is shown in English.
 * Each installation chooses which languages are on (only those are offered) and one default language,
 * which is always on: it is used before sign-in, for new users, and for anyone whose language is switched off.
 */
class Languages
{
    public const BUILTIN = ['en' => 'English', 'ar' => 'العربية', 'it' => 'Italiano'];

    /** Languages written right to left. */
    public const RTL = ['ar'];

    /** Languages that can be added (the most used ones for our customers): code => [name in the language, name in English]. */
    public const CATALOGUE = [
        'fr' => ['Français', 'French'], 'es' => ['Español', 'Spanish'], 'de' => ['Deutsch', 'German'],
    ];

    /** Added languages: code => ['on' => bool]. */
    public static function added(): array
    {
        return (array) setting('languages', []);
    }

    /** Languages that come with the code but are switched off on this installation. @return string[] */
    public static function builtinOff(): array
    {
        return array_values(array_intersect((array) setting('languages_off', []), array_keys(self::BUILTIN)));
    }

    /** The installation's default language (always on). */
    public static function default(): string
    {
        $d = (string) setting('language_default', 'en');
        return isset(self::BUILTIN[$d]) || (isset(self::CATALOGUE[$d]) && isset(self::added()[$d])) ? $d : 'en';
    }

    /** Languages people can choose now (switched on): code => name, the default first. */
    public static function all(): array
    {
        $out = array_diff_key(self::BUILTIN, array_flip(self::builtinOff()));
        foreach (self::added() as $code => $x) if (($x['on'] ?? false) && isset(self::CATALOGUE[$code])) $out[$code] = self::CATALOGUE[$code][0];
        $d = self::default();
        return [$d => self::name($d)] + $out;
    }

    public static function isOn(string $code): bool { return isset(self::all()[$code]); }

    /** Switch a language on or off (built-in or added); the default cannot be switched off. */
    public static function switch(string $code, bool $on): void
    {
        if (! $on && $code === self::default()) throw new \LogicException('The default language is always on.');
        if (isset(self::BUILTIN[$code])) {
            $off = array_values(array_diff(self::builtinOff(), [$code]));
            Setting::put('languages_off', $on ? $off : [...$off, $code]);
        } else {
            $all = self::added();
            $all[$code]['on'] = $on;
            self::save($all);
        }
        if (! $on) \App\Models\User::where('locale', $code)->update(['locale' => self::default()]);
    }

    /** Make a language the default; it is switched on. */
    public static function setDefault(string $code): void
    {
        if (! self::isOn($code)) self::switch($code, true);
        Setting::put('language_default', $code);
    }

    public static function name(string $code): string { return self::BUILTIN[$code] ?? self::CATALOGUE[$code][0] ?? $code; }

    public static function englishName(string $code): string { return ['en' => 'English', 'ar' => 'Arabic', 'it' => 'Italian'][$code] ?? self::CATALOGUE[$code][1] ?? $code; }

    public static function rtl(string $code): bool { return in_array($code, self::RTL, true); }

    public static function save(array $added): void { Setting::put('languages', $added); }

    /* ---------- texts ---------- */

    /** Every interface text (English) of the core and of all plugins found, whether on or not. @return string[] */
    public static function sourceKeys(): array
    {
        $keys = [];
        foreach ([lang_path('ar.json'), ...glob(base_path('modules/*/lang/ar.json')) ?: []] as $f) {
            $keys += array_flip(array_keys((array) json_decode((string) @file_get_contents($f), true)));
        }
        $keys = array_keys($keys);
        sort($keys, SORT_NATURAL | SORT_FLAG_CASE);
        return $keys;
    }

    public static function file(string $code): string { return rtrim(config('core.lang_path'), '/')."/$code.json"; }

    /** Translations saved for an added language: English => translation. */
    public static function texts(string $code): array
    {
        return (array) json_decode((string) @file_get_contents(self::file($code)), true);
    }

    /** Merge translations into the file (empty value removes one); written atomically under a lock. */
    public static function putTexts(string $code, array $changes): void
    {
        $dir = dirname(self::file($code));
        if (! is_dir($dir)) mkdir($dir, 0775, true);
        $lock = fopen(self::file($code).'.lock', 'c');
        flock($lock, LOCK_EX);
        try {
            $texts = self::texts($code);
            foreach ($changes as $k => $v) {
                $v = trim((string) $v);
                if ($v === '') unset($texts[$k]); else $texts[$k] = $v;
            }
            ksort($texts, SORT_NATURAL | SORT_FLAG_CASE);
            $tmp = self::file($code).'.tmp';
            file_put_contents($tmp, json_encode($texts, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)."\n");
            rename($tmp, self::file($code));
        } finally {
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    /** A translation keeps the placeholders (:name) and the plural parts (a|b) of the English text. */
    public static function fits(string $english, string $translation): bool
    {
        $marks = fn ($s) => collect(preg_match_all('/:[a-z_]+/i', $s, $m) ? $m[0] : [])->sort()->values()->all();
        return trim($translation) !== '' && $marks($english) === $marks($translation) && substr_count($english, '|') === substr_count($translation, '|');
    }
}
