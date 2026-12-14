<?php

namespace App\Sdk;

/** A checked message from another system, given to the plugin's webhook function. */
final class Event
{
    public function __construct(public readonly ?string $id, private string $body, private array $headers = []) {}

    public function body(): string { return $this->body; }

    public function json(?string $path = null, mixed $default = null): mixed { return (new Reply(200, $this->body))->json($path, $default); }

    public function header(string $name): ?string { return (new Reply(200, '', $this->headers))->header($name); }
}
