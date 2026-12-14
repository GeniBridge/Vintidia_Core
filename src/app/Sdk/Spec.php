<?php

namespace App\Sdk;

use App\Modules\Manifest;
use App\Modules\Modules;

/**
 * One connection as the plugin describes it in module.json ("connections"). It holds no secrets:
 * those are entered by the Super admin in Tools → Connections. Guide: docs/SDK.md.
 */
final class Spec
{
    public const AUTH = ['none', 'bearer', 'header', 'basic', 'oauth2'];
    private const HEADER = '/^[A-Za-z][A-Za-z0-9-]{0,60}$/';
    /** Set by the SDK itself; a plugin may not set them. */
    public const RESERVED = ['authorization', 'host', 'content-length', 'transfer-encoding', 'connection', 'cookie', 'proxy-authorization'];

    private function __construct(
        public readonly string $plugin, public readonly string $key, public readonly string $title,
        /** Live address, or null when each customer enters their own (url_editable). */
        public readonly ?string $url, public readonly ?string $testUrl, public readonly bool $urlEditable,
        public readonly string $auth, public readonly string $header, public readonly ?string $tokenUrl, public readonly ?string $testTokenUrl,
        /** Path opened by the "Test" button (GET). */
        public readonly ?string $check,
        /** @var array{type: string, header: string, algo: string, format: string, prefix: string, id_header: ?string}|null */
        public readonly ?array $webhook,
    ) {}

    /** @return array<string, self> key => spec; invalid entries are left out (the upload check names the problem) */
    public static function of(Manifest $m): array
    {
        $out = [];
        foreach ($m->connections as $key => $c) {
            if (self::problems([$key => $c])) continue;
            $w = $c['webhook'] ?? null;
            $out[$key] = new self($m->name, $key, $c['title'], self::clean($c['url'] ?? null), self::clean($c['test_url'] ?? null), (bool) ($c['url_editable'] ?? false),
                $c['auth'] ?? 'none', $c['header'] ?? 'X-Api-Key', $c['token_url'] ?? null, $c['test_token_url'] ?? null, $c['check'] ?? null,
                $w ? ['type' => $w['type'], 'header' => $w['header'], 'algo' => $w['algo'] ?? 'sha256', 'format' => $w['format'] ?? 'hex', 'prefix' => $w['prefix'] ?? '', 'id_header' => $w['id_header'] ?? null] : null);
        }
        return $out;
    }

    public static function find(string $plugin, string $key): ?self
    {
        $m = app(Modules::class)->get($plugin);
        return $m ? (self::of($m)[$key] ?? null) : null;
    }

    private static function clean(?string $url): ?string { return $url === null ? null : rtrim($url, '/'); }

    /** What is wrong with "connections" in a module.json. @return string[] */
    public static function problems(mixed $connections): array
    {
        if (! is_array($connections) || ($connections !== [] && array_is_list($connections))) return [__('"connections" must be an object: {"name": {…}}')];
        $p = [];
        foreach ($connections as $key => $c) {
            $at = fn (string $f) => "connections.$key.$f";
            if (! preg_match('/^[a-z][a-z0-9_]{1,39}$/', (string) $key) || ! is_array($c)) { $p[] = "connections.$key"; continue; }
            if (! is_string($c['title'] ?? null) || trim($c['title']) === '') $p[] = $at('title');
            $auth = $c['auth'] ?? 'none';
            if (! in_array($auth, self::AUTH, true)) $p[] = $at('auth');
            $own = ($c['url_editable'] ?? false) === true;
            if (! isset($c['url']) && ! $own && ! isset($c['webhook'])) $p[] = $at('url');
            foreach (['url', 'test_url', 'token_url', 'test_token_url'] as $f) if (isset($c[$f]) && (! is_string($c[$f]) || ! Guard::goodUrl($c[$f]))) $p[] = $at($f);
            if (isset($c['header']) && (! is_string($c['header']) || ! preg_match(self::HEADER, $c['header']) || in_array(strtolower($c['header']), self::RESERVED, true))) $p[] = $at('header');
            if ($auth === 'oauth2' && (! isset($c['token_url']) || (isset($c['test_url']) && ! isset($c['test_token_url'])))) $p[] = $at('token_url');
            if (isset($c['check']) && (! is_string($c['check']) || ! Guard::goodPath($c['check']))) $p[] = $at('check');
            if (isset($c['webhook'])) {
                $w = $c['webhook'];
                $ok = is_array($w) && in_array($w['type'] ?? null, ['hmac', 'token'], true) && is_string($w['header'] ?? null) && preg_match(self::HEADER, $w['header'])
                    && in_array($w['algo'] ?? 'sha256', ['sha256', 'sha512'], true) && in_array($w['format'] ?? 'hex', ['hex', 'base64'], true) && is_string($w['prefix'] ?? '')
                    && (! isset($w['id_header']) || (is_string($w['id_header']) && preg_match(self::HEADER, $w['id_header'])));
                if (! $ok) $p[] = $at('webhook');
            }
        }
        return $p;
    }

    /** The secret values the Super admin enters: key => label. */
    public function secrets(): array
    {
        return match ($this->auth) {
            'bearer' => ['token' => 'Access token'],
            'header' => ['token' => 'API key'],
            'basic' => ['user' => 'User name', 'password' => 'Password'],
            'oauth2' => ['client_id' => 'Client ID', 'client_secret' => 'Client secret'],
            default => [],
        };
    }

    /** practice.json of the plugin: made-up answers and events for developers. @return array{answers?: array, events?: array} */
    public function practice(): array
    {
        $f = app(Modules::class)->get($this->plugin)?->path.'/practice.json';
        $j = is_file($f) ? json_decode((string) file_get_contents($f), true) : null;
        return is_array($j[$this->key] ?? null) ? $j[$this->key] : [];
    }

    /** It calls out (false: it only receives events). */
    public function callsOut(): bool { return $this->url !== null || $this->urlEditable; }

    /** @return string[] */
    public function modes(): array { return ['live', ...($this->hasTest() ? ['test'] : []), ...(config('core.dev') ? ['practice'] : [])]; }

    public function hasTest(): bool { return $this->testUrl !== null || $this->urlEditable; }
}
