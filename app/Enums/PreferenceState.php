<?php

namespace App\Enums;

enum PreferenceState: string
{
    case Open = 'open';
    case Accepted = 'accepted';
    case Released = 'released';

    public function label(?string $locale = null): string
    {
        return __('booking.preference_states.'.$this->value, [], $locale);
    }
}
