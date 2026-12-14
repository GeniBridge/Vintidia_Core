<?php

namespace App\Sdk;

/** The other system's answer. An answer such as 404 or 422 is a Reply too: check ok(). */
final class Reply
{
    public function __construct(public readonly int $status, private string $body, private array $headers = []) {}

    public function ok(): bool { return $this->status >= 200 && $this->status < 300; }

    public function body(): string { return $this->body; }

    /** The whole JSON answer, or one value: json('order.id'). */
    public function json(?string $path = null, mixed $default = null): mixed
    {
        $j = json_decode($this->body, true);
        return $path === null ? ($j ?? $default) : data_get($j, $path, $default);
    }

    public function header(string $name): ?string
    {
        foreach ($this->headers as $k => $v) if (strcasecmp($k, $name) === 0) return is_array($v) ? ($v[0] ?? null) : $v;
        return null;
    }
}
