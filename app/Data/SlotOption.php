<?php

namespace App\Data;

use Carbon\CarbonImmutable;

final readonly class SlotOption
{
    public function __construct(
        public string $date,
        public string $start,
        public string $end,
        public string $status,
        public ?string $reasonKey = null,
        public ?string $reasonText = null,
    ) {}

    public function isFree(): bool
    {
        return $this->status === 'free';
    }

    public function startShort(): string
    {
        return substr($this->start, 0, 5);
    }

    public function endShort(): string
    {
        return substr($this->end, 0, 5);
    }

    public function label(): string
    {
        $start = CarbonImmutable::createFromFormat('H:i:s', $this->start, 'Asia/Kolkata')->format('h:i A');
        $end = CarbonImmutable::createFromFormat('H:i:s', $this->end, 'Asia/Kolkata')->format('h:i A');

        return "{$start} - {$end}";
    }

    public function reason(?string $locale = null): ?string
    {
        if ($this->reasonText !== null && $this->reasonText !== '') {
            return $this->reasonText;
        }

        if ($this->reasonKey === null) {
            return null;
        }

        return __($this->reasonKey, [], $locale);
    }

    /**
     * @return array{date: string, start: string, end: string, start_short: string, end_short: string, label: string, status: string, is_free: bool, reason: ?string, reason_key: ?string}
     */
    public function toArray(?string $locale = null): array
    {
        return [
            'date' => $this->date,
            'start' => $this->start,
            'end' => $this->end,
            'start_short' => $this->startShort(),
            'end_short' => $this->endShort(),
            'label' => $this->label(),
            'status' => $this->status,
            'is_free' => $this->isFree(),
            'reason' => $this->reason($locale),
            'reason_key' => $this->reasonKey,
        ];
    }
}
