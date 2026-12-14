<?php

namespace App\Apps;

use App\Sdk\Guard;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Carries a question to a connected plugin and its answer back. Both are plain data (JSON).
 *  - Being developed: the developer's computer fetches the questions ("php vintidia dev"); nothing connects to that computer.
 *  - Live: the question is sent to the plugin's https address, signed with its secret.
 */
class Bridge
{
    public const MAX = 1048576;
    private const WAIT = 10;

    public function ask(ConnectedPlugin $a, string $kind, array $body): array
    {
        if ($a->connected()) return $this->relay($a, $kind, $body);
        if ($a->url) return $this->post($a, $kind, $body);
        throw new PluginOffline(__('This plugin is not running. Its developer starts it with: php vintidia dev'));
    }

    private function relay(ConnectedPlugin $a, string $kind, array $body): array
    {
        $id = (string) Str::ulid();
        DB::table('app_messages')->insert(['id' => $id, 'app_id' => $a->id, 'kind' => $kind, 'body' => json_encode($body, JSON_UNESCAPED_UNICODE), 'status' => 'waiting', 'created_at' => now(), 'updated_at' => now()]);
        try {
            for ($end = microtime(true) + self::WAIT; microtime(true) < $end; usleep(60000)) {
                $m = DB::table('app_messages')->where('id', $id)->first(['status', 'reply']);
                if ($m && $m->status === 'done') return $this->read($a, (string) $m->reply);
            }
        } finally { DB::table('app_messages')->where('id', $id)->delete(); }
        throw new PluginOffline(__('The plugin did not answer in time.'));
    }

    private function post(ConnectedPlugin $a, string $kind, array $body): array
    {
        $json = json_encode(['kind' => $kind] + $body, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $time = (string) time();
        $host = (string) parse_url($a->url, PHP_URL_HOST);
        try {
            $ip = app(Guard::class)->publicIp($host);
            $r = Http::withHeaders(['X-Vintidia-Time' => $time, 'X-Vintidia-Signature' => hash_hmac('sha256', "$time.$json", $a->secret)])->connectTimeout(4)->timeout(self::WAIT)
                ->withOptions(['allow_redirects' => false, 'proxy' => '', 'curl' => [CURLOPT_RESOLVE => ["$host:443:".(str_contains($ip, ':') ? "[$ip]" : $ip)]],
                    'progress' => function ($total, $got) { if ($total > self::MAX || $got > self::MAX) throw new PluginOffline('too big'); }])
                ->withBody($json, 'application/json')->post($a->url);
        } catch (\Throwable) {
            throw new PluginOffline(__('The plugin did not answer in time.'));
        }
        if ($r->status() !== 200) { $this->fault($a, 'HTTP '.$r->status()); throw new PluginOffline(__('The plugin answered with an error.')); }
        return $this->read($a, $r->body());
    }

    private function read(ConnectedPlugin $a, string $json): array
    {
        $r = strlen($json) <= self::MAX ? json_decode($json, true, 32) : null;
        if (! is_array($r)) { $this->fault($a, 'The answer is not valid JSON'); throw new PluginOffline(__('The plugin answered with an error.')); }
        if (isset($r['error'])) { $this->fault($a, is_string($r['error']) ? $r['error'] : 'error'); throw new PluginOffline(__('The plugin answered with an error.')); }
        return $r;
    }

    public function fault(ConnectedPlugin $a, string $text): void { $a->forceFill(['last_error' => mb_substr($text, 0, 290)])->saveQuietly(); }
}
