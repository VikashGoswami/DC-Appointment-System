<?php

use App\Enums\MeetingType;
use App\Enums\PreferenceState;
use App\Enums\RequestStatus;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\Purpose;
use App\Models\RequestPreference;
use App\Services\RefNumberService;
use Illuminate\Database\UniqueConstraintViolationException;

it('generates sequential reference numbers per year and month', function (): void {
    $service = app(RefNumberService::class);

    expect($service->next(2026, 12))->toBe('DCD-2612-0001')
        ->and($service->next(2026, 12))->toBe('DCD-2612-0002')
        ->and($service->next(2027, 1))->toBe('DCD-2701-0001');
});

it('creates an appointment request with preferences via factories', function (): void {
    $purpose = Purpose::factory()->create();
    $request = AppointmentRequest::factory()->create([
        'purpose_id' => $purpose->id,
    ]);

    RequestPreference::factory()->create([
        'appointment_request_id' => $request->id,
        'priority' => 1,
        'preferred_date' => '2026-12-20',
    ]);
    RequestPreference::factory()->create([
        'appointment_request_id' => $request->id,
        'priority' => 2,
        'preferred_date' => '2026-12-21',
    ]);

    expect($request->preferences)->toHaveCount(2)
        ->and($request->status)->toBe(RequestStatus::Pending)
        ->and($request->meeting_type)->toBe(MeetingType::InPerson)
        ->and($request->preferences->first()->state)->toBe(PreferenceState::Open);
});

it('enforces unique slot_date and start_time on appointments', function (): void {
    $r1 = AppointmentRequest::factory()->create();
    $r2 = AppointmentRequest::factory()->create();

    Appointment::factory()->create([
        'appointment_request_id' => $r1->id,
        'slot_date' => '2026-12-22',
        'start_time' => '11:00:00',
    ]);

    expect(fn () => Appointment::factory()->create([
        'appointment_request_id' => $r2->id,
        'slot_date' => '2026-12-22',
        'start_time' => '11:00:00',
    ]))->toThrow(UniqueConstraintViolationException::class);
});

it('enforces unique preferred_date per appointment request', function (): void {
    $request = AppointmentRequest::factory()->create();

    RequestPreference::factory()->create([
        'appointment_request_id' => $request->id,
        'priority' => 1,
        'preferred_date' => '2026-12-22',
    ]);

    expect(fn () => RequestPreference::factory()->create([
        'appointment_request_id' => $request->id,
        'priority' => 2,
        'preferred_date' => '2026-12-22',
    ]))->toThrow(UniqueConstraintViolationException::class);
});
