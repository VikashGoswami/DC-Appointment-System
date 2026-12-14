<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AllowedDescription implements ValidationRule
{
    private const PATTERN = '/^[\p{L}\p{M}\p{N}\s.,\-\/():?\'"।]+$/u';

    public function __construct(
        private readonly int $maxChars = 500,
    ) {}

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail(__('booking.validation.description_chars'));

            return;
        }

        $trimmed = trim($value);
        if ($trimmed === '') {
            return;
        }

        if (preg_match(self::PATTERN, $trimmed) !== 1) {
            $fail(__('booking.validation.description_chars'));

            return;
        }

        if (mb_strlen($trimmed) > $this->maxChars) {
            $fail(__('booking.validation.description_chars_max', ['max' => $this->maxChars]));
        }
    }
}
