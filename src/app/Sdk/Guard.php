<?php

namespace App\Sdk;

/** Keeps the SDK on the public internet: https only, and never an address inside our own network. */
class Guard
{
    public static function goodUrl(string $url): bool
    {
        $u = parse_url($url);
        return is_array($u) && ($u['scheme'] ?? '') === 'https' && preg_match('/^(?=.{4,253}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{1,62}$/i', $u['host'] ?? '')
            && ! isset($u['user']) && ! isset($u['pass']) && ! isset($u['query']) && ! isset($u['fragment']) && ($u['port'] ?? 443) === 443 && self::goodPath($u['path'] ?? '/');
    }

    /** "/orders/55": starts with one slash, no "..", no query, no control characters. */
    public static function goodPath(string $path): bool
    {
        $plain = rawurldecode($path);
        return (bool) preg_match('#^/(?!/)[^\s?\#\\\\\x00-\x1F\x7F]*$#', $path) && ! preg_match('#(^|/)\.\.?(/|$)|[\x00-\x1F\x7F\\\\]#', $plain);
    }

    /** The public IP the request is tied to, so the name cannot point somewhere else a moment later. */
    public function publicIp(string $host): string
    {
        $ips = array_column(@dns_get_record($host, DNS_A) ?: [], 'ip') ?: array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6');
        if (! $ips) throw new ApiException('The address :host was not found.', ['host' => $host]);
        foreach ($ips as $ip) if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_GLOBAL_RANGE)) throw new ApiException('The address :host is not on the public internet.', ['host' => $host]);
        return $ips[0];
    }
}
