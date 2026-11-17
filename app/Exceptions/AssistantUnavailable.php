<?php

namespace App\Exceptions;

use RuntimeException;

class AssistantUnavailable extends RuntimeException
{
    public function __construct(public readonly string $reason, public readonly int $status = 503, public readonly int $retryAfter = 30)
    {
        parent::__construct('The assistant is temporarily unavailable.');
    }
}
