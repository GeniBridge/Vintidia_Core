<?php

namespace App\Sdk;

/** The other system could not be reached, or the connection is not set up. The message is translated and never holds a secret. */
class ApiException extends \RuntimeException
{
    public function __construct(string $text, array $with = []) { parent::__construct(__($text, $with)); }
}
