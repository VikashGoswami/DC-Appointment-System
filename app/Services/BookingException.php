<?php

namespace App\Services;

use RuntimeException;

class BookingException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        public readonly string $codeKey = 'booking_error',
        public readonly array $context = [],
    ) {
        parent::__construct($message);
    }
}
