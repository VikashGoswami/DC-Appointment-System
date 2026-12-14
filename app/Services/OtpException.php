<?php

namespace App\Services;

use RuntimeException;

class OtpException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly string $reasonCode,
        public readonly int $retryAfter = 0,
        public readonly int $remainingAttempts = 0,
    ) {
        parent::__construct($message);
    }
}
