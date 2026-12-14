<?php

namespace App\Modules;

/** One plugin's module.json. */
final class Manifest
{
    public function __construct(
        public readonly string $name,
        public readonly string $title,
        public readonly string $description,
        public readonly string $version,
        public readonly string $core,
        /** @var array<string, string> plugin => version constraint */
        public readonly array $requires,
        /** @var string[] */
        public readonly array $conflicts,
        /** @var string[] */
        public readonly array $industries,
        public readonly string $provider,
        public readonly string $icon,
        public readonly string $path,
        /** Where the plugin's own menu goes: {"place": "top" | "users" | "tools" | "settings", "order": 50} */
        public readonly array $menu = [],
        /** Other systems this plugin talks to (docs/SDK.md) */
        public readonly array $connections = [],
    ) {}

    public static function read(string $dir): ?self
    {
        $j = json_decode((string) @file_get_contents("$dir/module.json"), true);
        if (! is_array($j) || ! preg_match('/^[a-z][a-z0-9_]{1,39}$/', $j['name'] ?? '') || empty($j['provider']) || empty($j['version'])) return null;
        return new self($j['name'], $j['title'] ?? $j['name'], $j['description'] ?? '', $j['version'], $j['core'] ?? '*',
            (array) ($j['requires'] ?? []), (array) ($j['conflicts'] ?? []), (array) ($j['industries'] ?? ['all']), $j['provider'], $j['icon'] ?? 'puzzle', $dir, (array) ($j['menu'] ?? []), is_array($j['connections'] ?? null) ? $j['connections'] : []);
    }

    public function migrations(): string { return $this->path.'/database/migrations'; }

    /** "1.2.0" against ">=1.0 <2.0", "^1.2", "1.2.0" or "*". */
    public static function satisfies(string $version, string $constraint): bool
    {
        foreach (preg_split('/[\s,]+/', trim($constraint), -1, PREG_SPLIT_NO_EMPTY) as $c) {
            if ($c === '*') continue;
            if (! preg_match('/^(>=|<=|>|<|=|\^)?v?(\d+(?:\.\d+){0,2})$/', $c, $m)) return false;
            [$op, $v] = [$m[1] ?: '=', self::norm($m[2])];
            $ok = match ($op) {
                '^' => version_compare(self::norm($version), $v, '>=') && (int) $version === (int) $v,
                '=' => version_compare(self::norm($version), $v, '=='),
                default => version_compare(self::norm($version), $v, $op),
            };
            if (! $ok) return false;
        }
        return true;
    }

    private static function norm(string $v): string { return implode('.', array_pad(explode('.', $v), 3, '0')); }
}
