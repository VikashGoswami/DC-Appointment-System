<?php

namespace App\Services;

use App\Data\SlotOption;
use App\Enums\MeetingType;
use App\Models\Appointment;
use App\Models\BlockedDate;
use App\Models\SlotRule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class SlotAvailabilityService
{
    /**
     * @return Collection<int, SlotOption>
     */
    public function getSlots(
        CarbonInterface|string $date,
        MeetingType $meetingType,
        bool $isOverride = false,
        bool $ignoreLeadWindow = false,
    ): Collection {
        $targetDate = $this->normalizeDate($date);
        $now = CarbonImmutable::now('Asia/Kolkata');

        $minLeadDays = (int) config('booking.min_lead_days', 2);
        $maxAdvanceDays = (int) config('booking.max_advance_days', 30);

        $earliest = $ignoreLeadWindow
            ? $now
            : $now->startOfDay()->addDays($minLeadDays);
        $latest = $now->addDays($maxAdvanceDays)->endOfDay();

        if (! $isOverride) {
            if ($targetDate->endOfDay()->lt($earliest) || $targetDate->startOfDay()->gt($latest)) {
                return collect();
            }
        }

        $rules = SlotRule::query()
            ->active()
            ->where('meeting_type', $meetingType->value)
            ->where('weekday', $targetDate->dayOfWeek)
            ->orderBy('start_time')
            ->get();

        if ($rules->isEmpty()) {
            return collect();
        }

        $dateString = $targetDate->format('Y-m-d');

        $appointments = Appointment::query()
            ->whereDate('slot_date', $dateString)
            ->get(['start_time', 'end_time', 'meeting_type']);

        $blockedDates = BlockedDate::query()
            ->whereDate('block_date', $dateString)
            ->where(function ($query) use ($meetingType): void {
                $query->whereNull('meeting_type')
                    ->orWhere('meeting_type', $meetingType->value);
            })
            ->get(['from_time', 'to_time', 'reason']);

        $maxPerDay = $rules->whereNotNull('max_per_day')->max('max_per_day');
        $bookedCountForType = $appointments
            ->where('meeting_type', $meetingType)
            ->count();
        $isDayCapReached = ! $isOverride && $maxPerDay !== null && $bookedCountForType >= (int) $maxPerDay;

        $generated = collect();
        $seenStarts = [];

        foreach ($rules as $rule) {
            $cursor = CarbonImmutable::parse($dateString.' '.$rule->start_time, 'Asia/Kolkata');
            $ruleEnd = CarbonImmutable::parse($dateString.' '.$rule->end_time, 'Asia/Kolkata');
            $stepMinutes = $rule->duration_min + $rule->buffer_min;

            if ($stepMinutes <= 0 || $rule->duration_min <= 0) {
                continue;
            }

            while ($cursor->addMinutes($rule->duration_min)->lte($ruleEnd)) {
                $slotEnd = $cursor->addMinutes($rule->duration_min);
                $startStr = $cursor->format('H:i:s');
                $endStr = $slotEnd->format('H:i:s');

                if (isset($seenStarts[$startStr])) {
                    $cursor = $cursor->addMinutes($stepMinutes);

                    continue;
                }
                $seenStarts[$startStr] = true;

                $status = 'free';
                $reasonKey = null;
                $reasonText = null;

                $isTaken = $appointments->contains(function (Appointment $appointment) use ($startStr, $endStr): bool {
                    return $this->timesOverlap($startStr, $endStr, (string) $appointment->start_time, (string) $appointment->end_time);
                });

                if ($isTaken) {
                    $status = 'taken';
                    $reasonKey = 'booking.slot_reasons.taken';
                } elseif (! $isOverride && $cursor->lt($earliest)) {
                    $status = 'past';
                    $reasonKey = 'booking.slot_reasons.past';
                } elseif (! $isOverride) {
                    $blockingRow = $blockedDates->first(function (BlockedDate $blocked) use ($startStr, $endStr): bool {
                        if ($blocked->from_time === null || $blocked->to_time === null) {
                            return true;
                        }

                        return $this->timesOverlap($startStr, $endStr, (string) $blocked->from_time, (string) $blocked->to_time);
                    });

                    if ($blockingRow !== null) {
                        $status = 'blocked';
                        $reasonKey = 'booking.slot_reasons.blocked';
                        $reasonText = $blockingRow->reason;
                    } elseif ($isDayCapReached) {
                        $status = 'full';
                        $reasonKey = 'booking.slot_reasons.full';
                    }
                }

                $generated->push(new SlotOption(
                    date: $dateString,
                    start: $startStr,
                    end: $endStr,
                    status: $status,
                    reasonKey: $reasonKey,
                    reasonText: $reasonText,
                ));

                $cursor = $cursor->addMinutes($stepMinutes);
            }
        }

        return $generated->sortBy('start')->values();
    }

    public function getWindowErrorKey(CarbonInterface|string $date): ?string
    {
        $targetDate = $this->normalizeDate($date);
        $now = CarbonImmutable::now('Asia/Kolkata');
        $earliest = $now->startOfDay()->addDays((int) config('booking.min_lead_days', 2));
        $latest = $now->addDays((int) config('booking.max_advance_days', 30))->endOfDay();

        if ($targetDate->endOfDay()->lt($earliest)) {
            return 'booking.slot_reasons.too_early';
        }

        if ($targetDate->startOfDay()->gt($latest)) {
            return 'booking.slot_reasons.too_far';
        }

        return null;
    }

    /**
     * @return array<string, array{free_count: int, first_start: ?string, is_blocked: bool, blocked_reason: ?string, is_sunday: bool}>
     */
    public function getBookableDatesSummary(MeetingType $meetingType): array
    {
        $now = CarbonImmutable::now('Asia/Kolkata');
        $cursor = $now->startOfDay()->addDays((int) config('booking.min_lead_days', 2));
        $end = $now->startOfDay()->addDays((int) config('booking.max_advance_days', 30));

        $fullDayBlocks = BlockedDate::query()
            ->whereBetween('block_date', [$cursor->format('Y-m-d'), $end->format('Y-m-d')])
            ->whereNull('from_time')
            ->whereNull('to_time')
            ->where(function ($query) use ($meetingType): void {
                $query->whereNull('meeting_type')
                    ->orWhere('meeting_type', $meetingType->value);
            })
            ->get()
            ->keyBy(fn (BlockedDate $b): string => $b->block_date->format('Y-m-d'));

        $summary = [];
        while ($cursor->lte($end)) {
            $dateStr = $cursor->format('Y-m-d');
            $slots = $this->getSlots($dateStr, $meetingType);
            $freeSlots = $slots->filter(fn (SlotOption $s): bool => $s->isFree());
            $firstFree = $freeSlots->first();
            /** @var BlockedDate|null $block */
            $block = $fullDayBlocks->get($dateStr);
            $allBlocked = $slots->isNotEmpty() && $slots->every(fn (SlotOption $s): bool => $s->status === 'blocked');

            $blockedReason = $block !== null
                ? $block->reason
                : ($allBlocked ? $slots->first()->reason() : null);

            $summary[$dateStr] = [
                'free_count' => $freeSlots->count(),
                'first_start' => $firstFree?->start,
                'is_blocked' => $block !== null || $allBlocked,
                'blocked_reason' => $blockedReason,
                'is_sunday' => $cursor->dayOfWeek === 0,
            ];
            $cursor = $cursor->addDay();
        }

        return $summary;
    }

    public function isSlotFree(
        CarbonInterface|string $date,
        string $startTime,
        string $endTime,
        ?MeetingType $meetingType = null,
        bool $isOverride = false,
        bool $ignoreLeadWindow = false,
    ): bool {
        $dateString = $this->normalizeDate($date)->format('Y-m-d');
        $startNormalized = $this->normalizeTime($startTime);
        $endNormalized = $this->normalizeTime($endTime);

        if ($startNormalized >= $endNormalized) {
            return false;
        }

        $hasOverlap = Appointment::query()
            ->whereDate('slot_date', $dateString)
            ->get(['start_time', 'end_time'])
            ->contains(function (Appointment $appointment) use ($startNormalized, $endNormalized): bool {
                return $this->timesOverlap($startNormalized, $endNormalized, (string) $appointment->start_time, (string) $appointment->end_time);
            });

        if ($hasOverlap) {
            return false;
        }

        if ($isOverride) {
            return true;
        }

        if ($meetingType === null) {
            return false;
        }

        return $this->getSlots($dateString, $meetingType, false, $ignoreLeadWindow)
            ->contains(fn (SlotOption $slot): bool => $slot->isFree()
                && $slot->start === $startNormalized
                && $slot->end === $endNormalized);
    }

    /**
     * @return Collection<int, SlotOption>
     */
    public function nextFreeSlots(
        MeetingType $meetingType,
        CarbonInterface|string|null $fromDate = null,
        int $limit = 10,
    ): Collection {
        $now = CarbonImmutable::now('Asia/Kolkata');
        $maxAdvanceDays = (int) config('booking.max_advance_days', 30);
        $start = $fromDate !== null ? $this->normalizeDate($fromDate) : $now;
        $end = $now->addDays($maxAdvanceDays);

        $results = collect();
        $cursor = $start->startOfDay();

        while ($cursor->lte($end) && $results->count() < $limit) {
            $free = $this->getSlots($cursor, $meetingType)->filter(fn (SlotOption $slot): bool => $slot->isFree());
            foreach ($free as $slot) {
                $results->push($slot);
                if ($results->count() >= $limit) {
                    break;
                }
            }
            $cursor = $cursor->addDay();
        }

        return $results;
    }

    public function evaluateSlotStatus(
        CarbonInterface|string $date,
        string $startTime,
        string $endTime,
        MeetingType $meetingType,
    ): SlotOption {
        $dateString = $this->normalizeDate($date)->format('Y-m-d');
        $startNormalized = $this->normalizeTime($startTime);
        $endNormalized = $this->normalizeTime($endTime);

        $match = $this->getSlots($dateString, $meetingType, false, true)
            ->first(fn (SlotOption $slot): bool => $slot->start === $startNormalized && $slot->end === $endNormalized);

        if ($match !== null) {
            return $match;
        }

        $isTaken = Appointment::query()
            ->whereDate('slot_date', $dateString)
            ->get(['start_time', 'end_time'])
            ->contains(fn (Appointment $appt): bool => $this->timesOverlap($startNormalized, $endNormalized, (string) $appt->start_time, (string) $appt->end_time));

        if ($isTaken) {
            return new SlotOption($dateString, $startNormalized, $endNormalized, 'taken', 'booking.slot_reasons.taken');
        }

        return new SlotOption($dateString, $startNormalized, $endNormalized, 'blocked', 'booking.slot_reasons.blocked');
    }

    private function normalizeDate(CarbonInterface|string $date): CarbonImmutable
    {
        if ($date instanceof CarbonInterface) {
            return CarbonImmutable::instance($date)->setTimezone('Asia/Kolkata');
        }

        return CarbonImmutable::parse($date, 'Asia/Kolkata');
    }

    private function normalizeTime(string $time): string
    {
        if (strlen($time) === 5) {
            return $time.':00';
        }

        return $time;
    }

    private function timesOverlap(string $startA, string $endA, string $startB, string $endB): bool
    {
        return $startA < $endB && $endA > $startB;
    }
}
