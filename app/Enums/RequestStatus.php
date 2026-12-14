<?php

namespace App\Enums;

enum RequestStatus: string
{
    case Pending = 'pending';
    case Approved = 'approved';
    case RescheduleSuggested = 'reschedule_suggested';
    case Rejected = 'rejected';
    case Cancelled = 'cancelled';
    case Completed = 'completed';
    case NoShow = 'no_show';

    /**
     * @return list<self>
     */
    public static function activeStatuses(): array
    {
        return [
            self::Pending,
            self::Approved,
            self::RescheduleSuggested,
        ];
    }

    /**
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [
                self::Approved,
                self::RescheduleSuggested,
                self::Rejected,
                self::Cancelled,
            ],
            self::RescheduleSuggested => [
                self::Approved,
                self::Pending,
                self::Cancelled,
            ],
            self::Approved => [
                self::Cancelled,
                self::Completed,
                self::NoShow,
            ],
            self::Rejected, self::Cancelled, self::Completed, self::NoShow => [],
        };
    }

    public function canTransitionTo(self $next): bool
    {
        return in_array($next, $this->allowedTransitions(), true);
    }

    public function isActive(): bool
    {
        return in_array($this, self::activeStatuses(), true);
    }

    public function isFinal(): bool
    {
        return $this->allowedTransitions() === [];
    }

    public function label(?string $locale = null): string
    {
        return __('booking.statuses.'.$this->value, [], $locale);
    }

    public function badgeColor(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Approved => 'success',
            self::RescheduleSuggested => 'info',
            self::Rejected, self::NoShow => 'danger',
            self::Cancelled => 'gray',
            self::Completed => 'success',
        };
    }
}
