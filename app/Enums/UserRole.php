<?php

namespace App\Enums;

enum UserRole: string
{
    case SuperAdmin = 'super_admin';
    case Staff = 'staff';

    public function label(?string $locale = null): string
    {
        return __('booking.roles.'.$this->value, [], $locale);
    }
}
