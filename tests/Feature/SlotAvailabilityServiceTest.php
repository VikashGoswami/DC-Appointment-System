<?php

use App\Enums\MeetingType;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\BlockedDate;
use App\Models\SlotRule;
use App\Services\SlotAvailabilityService;
use Carbon\CarbonImmutable;
use Database\Seeders\BlockedDateSeeder;
use Database\Seeders\SlotRuleSeeder;

beforeEach(function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 09:00:00', 'Asia/Kolkata'));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('generates slots from weekday rules with buffer', function (): void {
    // 2026-12-16 is Wednesday (weekday = 3)
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);

    $service = app(SlotAvailabilityService::class);
    $slots = $service->getSlots('2026-12-16', MeetingType::InPerson);

    // 11:00-11:15, 11:20-11:35, 11:40-11:55
    expect($slots)->toHaveCount(3)
        ->and($slots->pluck('start')->all())->toBe(['11:00:00', '11:20:00', '11:40:00'])
        ->and($slots->every(fn ($s): bool => $s->isFree()))->toBeTrue();
});

it('rejects past and too-far dates', function (): void {
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 1,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);

    $service = app(SlotAvailabilityService::class);

    // Today (2026-12-14) and tomorrow (2026-12-15) are before the 2-day minimum window
    expect($service->getSlots('2026-12-14', MeetingType::InPerson))->toBeEmpty()
        ->and($service->getWindowErrorKey('2026-12-14'))->toBe('booking.slot_reasons.too_early')
        ->and($service->getWindowErrorKey('2026-12-15'))->toBe('booking.slot_reasons.too_early');

    // 35 days ahead exceeds 30 day max
    expect($service->getSlots('2027-01-18', MeetingType::InPerson))->toBeEmpty()
        ->and($service->getWindowErrorKey('2027-01-18'))->toBe('booking.slot_reasons.too_far');
});

it('marks slots blocked for full day or time range', function (): void {
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);

    BlockedDate::factory()->create([
        'block_date' => '2026-12-16',
        'from_time' => '11:15:00',
        'to_time' => '11:45:00',
        'meeting_type' => null,
        'reason' => 'Review meeting',
    ]);

    $service = app(SlotAvailabilityService::class);
    $slots = $service->getSlots('2026-12-16', MeetingType::InPerson);

    expect($slots[0]->status)->toBe('free')
        ->and($slots[1]->status)->toBe('blocked')
        ->and($slots[2]->status)->toBe('blocked');

    // Full day block on another date
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 4,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);
    BlockedDate::factory()->create([
        'block_date' => '2026-12-17',
        'from_time' => null,
        'to_time' => null,
    ]);

    $thursdaySlots = $service->getSlots('2026-12-17', MeetingType::InPerson);
    expect($thursdaySlots->every(fn ($s): bool => $s->status === 'blocked'))->toBeTrue();
});

it('enforces cross-type appointment conflicts and daily cap', function (): void {
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
        'max_per_day' => 2,
    ]);
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::Video,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 10,
        'buffer_min' => 5,
    ]);

    $req1 = AppointmentRequest::factory()->video()->create();
    Appointment::factory()->create([
        'appointment_request_id' => $req1->id,
        'meeting_type' => MeetingType::Video,
        'slot_date' => '2026-12-16',
        'start_time' => '11:00:00',
        'end_time' => '11:10:00',
    ]);

    $service = app(SlotAvailabilityService::class);
    $inPersonSlots = $service->getSlots('2026-12-16', MeetingType::InPerson);

    // 11:00-11:15 overlaps with the video appointment 11:00-11:10
    expect($inPersonSlots[0]->status)->toBe('taken')
        ->and($inPersonSlots[1]->status)->toBe('free');

    // Now fill up to max_per_day = 2 for InPerson
    $req2 = AppointmentRequest::factory()->create();
    Appointment::factory()->create([
        'appointment_request_id' => $req2->id,
        'meeting_type' => MeetingType::InPerson,
        'slot_date' => '2026-12-16',
        'start_time' => '11:20:00',
        'end_time' => '11:35:00',
    ]);
    $req3 = AppointmentRequest::factory()->create();
    Appointment::factory()->create([
        'appointment_request_id' => $req3->id,
        'meeting_type' => MeetingType::InPerson,
        'slot_date' => '2026-12-16',
        'start_time' => '11:40:00',
        'end_time' => '11:55:00',
    ]);

    // Add another rule for afternoon to test cap marks remaining slots full
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '17:00:00',
        'end_time' => '17:30:00',
        'duration_min' => 15,
        'buffer_min' => 0,
        'max_per_day' => 2,
    ]);

    $updatedSlots = $service->getSlots('2026-12-16', MeetingType::InPerson);
    $afternoon = $updatedSlots->firstWhere('start', '17:00:00');
    expect($afternoon->status)->toBe('full');
});

it('seeds Saturday as working day, Sundays disabled, and 25 Dec holiday blocked in calendar summary', function (): void {
    $this->seed(SlotRuleSeeder::class);
    $this->seed(BlockedDateSeeder::class);

    $service = app(SlotAvailabilityService::class);
    $summary = $service->getBookableDatesSummary(MeetingType::InPerson);

    // 2026-12-19 is Saturday (working day)
    expect($summary['2026-12-19']['free_count'])->toBeGreaterThan(0)
        ->and($summary['2026-12-19']['is_sunday'])->toBeFalse()
        ->and($summary['2026-12-19']['is_blocked'])->toBeFalse();

    // 2026-12-20 is Sunday (disabled)
    expect($summary['2026-12-20']['free_count'])->toBe(0)
        ->and($summary['2026-12-20']['is_sunday'])->toBeTrue();

    // 2026-12-25 is Christmas Holiday (blocked)
    expect($summary['2026-12-25']['free_count'])->toBe(0)
        ->and($summary['2026-12-25']['is_blocked'])->toBeTrue()
        ->and($summary['2026-12-25']['blocked_reason'])->toBe('Christmas Holiday (25 December)');
});

it('evaluates tomorrow slot as free for admin review even when inside citizen 2-day lead window', function (): void {
    $this->seed(SlotRuleSeeder::class);

    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-15 00:15:00', 'Asia/Kolkata'));

    $service = app(SlotAvailabilityService::class);

    // Citizen booking window starts on 17 Dec (+2 days), so 16 Dec is excluded from citizen summary
    $summary = $service->getBookableDatesSummary(MeetingType::InPerson);
    expect($summary)->not->toHaveKey('2026-12-16')
        ->and($summary['2026-12-17']['free_count'])->toBeGreaterThan(0);

    // Admin evaluation for already-submitted 16 Dec preference shows 'free', not 'blocked'
    $eval = $service->evaluateSlotStatus('2026-12-16', '11:00:00', '11:15:00', MeetingType::InPerson);
    expect($eval->status)->toBe('free');
});
