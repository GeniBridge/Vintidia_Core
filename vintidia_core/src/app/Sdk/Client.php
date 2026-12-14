<?php

namespace App\Sdk;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Http;

/**
 * Calls one connection. Adds the sign-in, time limits, retries and the call log; the plugin never sees a secret.
 * Reading is tried up to 3 times. Writing is sent once, unless once('order-55') names it for the other system.
 */
final class Client
{
    private const MAX_BYTES = 5 * 1048576;
    private const SECONDS = 10;

    private array $headers = [];
    private bool $form = false;
    private ?string $once = null;

    public function __construct(private Spec $spec, private Connection $c) {}

    public function get(string $path, array $query = []): Reply { return $this->call('GET', $path, $query, []); }
    public function post(string $path, array $data = []): Reply { return $this->call('POST', $path, [], $data); }
    public function put(string $path, array $data = []): Reply { return $this->call('PUT', $path, [], $data); }
    public function patch(string $path, array $data = []): Reply { return $this->call('PATCH', $path, [], $data); }
    public function delete(string $path, array $data = []): Reply { return $this->call('DELETE', $path, [], $data); }

    /** Extra headers; the sign-in headers cannot be changed. */
    public function headers(array $headers): self
    {
        foreach ($headers as $k => $v) if (in_array(strtolower((string) $k), [...Spec::RESERVED, strtolower($this->spec->header)], true) || preg_match('/[\r\n]/', $k.$v)) throw new \InvalidArgumentException("Header $k cannot be set.");
        $x = clone $this; $x->headers = $headers + $this->headers; return $x;
    }

    /** Send as a form instead of JSON. */
    public function form(): self { $x = clone $this; $x->form = true; return $x; }

    /** Names this action, so it is safe to send again: sent as Idempotency-Key. Only for systems that support it. */
    public function once(string $key): self { $x = clone $this; $x->once = $key; return $x; }

    private function call(string $method, string $path, array $query, array $data): Reply
    {
        if (! Guard::goodPath($path)) throw new \InvalidArgumentException('The path must look like /orders/55; give the rest as data.');
        if ($this->c->mode === 'practice') return $this->practice($method, $path);
        $url = $this->c->url($this->spec).$path;
        $again = $method === 'GET' || $this->once !== null;
        $start = microtime(true);
        $renewed = false;
        for ($try = 1; ; $try++) {
            $status = null; $error = ''; $reply = null;
            try {
                $opts = $method === 'GET' ? ($query ? ['query' => $query] : []) : ($data ? [$this->form ? 'form_params' : 'json' => $data] : []);
                $reply = $this->send($method, $url, $opts, $this->signIn() + ($this->once ? ['Idempotency-Key' => $this->once] : []) + $this->headers);
                $status = $reply->status;
                if ($status === 401 && $this->spec->auth === 'oauth2' && ! $renewed) { $renewed = true; Cache::forget($this->tokenKey()); $this->log($method, $path, $status, $start, ''); continue; }
            } catch (ConnectionException) {
                $error = 'No answer from the other system.';
            } catch (ApiException $e) {
                $this->log($method, $path, null, $start, $e->getMessage()); throw $e;
            }
            $this->log($method, $path, $status, $start, $error);
            $later = $error !== '' || in_array($status, [429, 502, 503, 504], true);
            if (! $later || ! $again || $try >= 3 || microtime(true) - $start > 20) break;
            $wait = min(5, max((int) $reply?->header('Retry-After'), 0)) * 1000 ?: 300 * $try;
            if (! app()->runningUnitTests()) usleep($wait * 1000);
        }
        if ($reply === null) throw new ApiException('No answer from the other system.');
        return $reply;
    }

    /** Practice mode: the answer comes from the plugin's practice.json; nothing leaves this server. */
    private function practice(string $method, string $path): Reply
    {
        $start = microtime(true);
        $answers = (array) ($this->spec->practice()['answers'] ?? []);
        $a = $answers["$method $path"] ?? collect($answers)->first(fn ($x, $k) => \Illuminate\Support\Str::is($k, "$method $path"));
        $status = (int) ($a['status'] ?? ($a === null ? 404 : 200));
        Call::add($this->spec->plugin, $this->spec->key, 'out', $method, $path, $status, (int) ((microtime(true) - $start) * 1000), $a === null ? 'No answer for this call in practice.json' : 'practice');
        return new Reply($status, (string) json_encode($a === null ? ['error' => "Add \"$method $path\" to practice.json"] : ($a['body'] ?? null)), (array) ($a['headers'] ?? []));
    }

    private function send(string $method, string $url, array $opts, array $headers): Reply
    {
        $host = (string) parse_url($url, PHP_URL_HOST);
        $ip = app(Guard::class)->publicIp($host);
        $ip = str_contains($ip, ':') ? "[$ip]" : $ip;
        $r = Http::withHeaders($headers + ['Accept' => 'application/json', 'User-Agent' => 'Vintidia-Core/'.config('core.version')])
            ->connectTimeout(5)->timeout(self::SECONDS)
            ->withOptions([
                'allow_redirects' => false, 'proxy' => '', 'curl' => [CURLOPT_RESOLVE => ["$host:443:$ip"]],
                'progress' => function ($total, $got) { if ($total > self::MAX_BYTES || $got > self::MAX_BYTES) throw new ApiException('The answer is too big (over 5 MB).'); },
            ])->send($method, $url, $opts);
        return new Reply($r->status(), $r->body(), $r->headers());
    }

    /** @return array<string, string> */
    private function signIn(): array
    {
        $v = $this->c->values();
        return match ($this->spec->auth) {
            'bearer' => ['Authorization' => 'Bearer '.$v['token']],
            'header' => [$this->spec->header => $v['token']],
            'basic' => ['Authorization' => 'Basic '.base64_encode($v['user'].':'.$v['password'])],
            'oauth2' => ['Authorization' => 'Bearer '.$this->token()],
            default => [],
        };
    }

    private function tokenKey(): string { return "sdk-token:{$this->spec->plugin}.{$this->spec->key}:{$this->c->mode}:".substr(hash('sha256', (string) json_encode($this->c->values())), 0, 16); }

    /** OAuth 2 "client credentials": the short-lived token is kept encrypted until it ends. */
    private function token(): string
    {
        if ($t = Cache::get($this->tokenKey())) return Crypt::decryptString($t);
        $v = $this->c->values();
        $r = $this->send('POST', $this->c->mode === 'test' && $this->spec->testTokenUrl ? $this->spec->testTokenUrl : $this->spec->tokenUrl,
            ['form_params' => ['grant_type' => 'client_credentials', 'client_id' => $v['client_id'], 'client_secret' => $v['client_secret']]], []);
        $t = $r->json('access_token');
        if (! $r->ok() || ! is_string($t) || $t === '') throw new ApiException('The other system refused the sign-in details.');
        Cache::put($this->tokenKey(), Crypt::encryptString($t), max(30, (int) $r->json('expires_in', 300) - 60));
        return $t;
    }

    private function log(string $method, string $path, ?int $status, float $start, string $error): void
    {
        $bad = $error !== '' ? $error : ($status >= 400 || ($status >= 300 && $status < 400) ? "HTTP $status" : '');
        Call::add($this->spec->plugin, $this->spec->key, 'out', $method, $path, $status, (int) ((microtime(true) - $start) * 1000), $bad);
        if ($bad === '') $this->c->forceFill(['last_ok_at' => now(), 'last_error' => ''])->save();
        else $this->c->forceFill(['last_error' => mb_substr($bad, 0, 190)])->save();
    }
}
