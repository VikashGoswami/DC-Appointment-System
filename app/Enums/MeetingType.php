<?php

namespace App\Enums;

enum MeetingType: string
{
    case InPerson = 'in_person';
    case Video = 'video';

    public function label(?string $locale = null): string
    {
        return __('booking.meeting_types.'.$this->value, [], $locale);
    }

    public function description(?string $locale = null): string
    {
        return __('booking.meeting_type_descriptions.'.$this->value, [], $locale);
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::InPerson => 'info',
            self::Video => 'primary',
        };
    }
}
