<?php

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Mail\RequestReceivedMail;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\RequestPreference;
use Carbon\CarbonImmutable;

beforeEach(function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 09:00:00', 'Asia/Kolkata'));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('returns generic error on mismatched ref_no and email', function (): void {
    AppointmentRequest::factory()->create([
        'ref_no' => 'DCD-2026-00001',
        'email' => 'owner@example.com',
    ]);

    $this->post('/status', [
        'ref_no' => 'DCD-2026-00001',
        'email' => 'wrong@example.com',
    ])->assertSessionHasErrors('lookup');
});

it('shows video join link only within 10 minutes before slot and enforces 2h cancel cutoff', function (): void {
    $req = AppointmentRequest::factory()->video()->create([
        'ref_no' => 'DCD-2026-00002',
        'email' => 'video@example.com',
        'status' => RequestStatus::Approved,
    ]);

    Appointment::factory()->create([
        'appointment_request_id' => $req->id,
        'meeting_type' => MeetingType::Video,
        'slot_date' => '2026-12-14',
        'start_time' => '12:00:00',
        'end_time' => '12:10:00',
        'meeting_link' => 'https://meet.google.com/abc-defg-hij',
    ]);

    $this->post('/status', [
        'ref_no' => 'DCD-2026-00002',
        'email' => 'video@example.com',
    ])->assertRedirect(route('status.show', $req));

    // At 09:00 (3h before 12:00): join button NOT shown yet, cancel allowed
    $this->get(route('status.show', $req))
        ->assertOk()
        ->assertDontSee('https://meet.google.com/abc-defg-hij');

    // At 11:52 (8 min before 12:00): join button IS shown, cancel past 2h cutoff fails
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 11:52:00', 'Asia/Kolkata'));

    $this->get(route('status.show', $req))
        ->assertOk()
        ->assertSee('https://meet.google.com/abc-defg-hij');

    $this->post(route('status.cancel', $req))
        ->assertSessionHasErrors('cancel');
});

it('hides preference timings in received email and citizen status page before approval', function (): void {
    $req = AppointmentRequest::factory()->create([
        'ref_no' => 'DCD-2026-00099',
        'email' => 'datesonly@example.com',
        'status' => RequestStatus::Pending,
        'locale' => 'en',
    ]);

    RequestPreference::factory()->create([
        'appointment_request_id' => $req->id,
        'priority' => 1,
        'preferred_date' => '2026-12-16',
        'preferred_start' => '11:00:00',
        'preferred_end' => '11:15:00',
    ]);

    $renderedMail = (new RequestReceivedMail($req->fresh(['purpose', 'preferences'])))->render();

    expect($renderedMail)
        ->toContain('16 Dec 2026')
        ->not->toContain('11:00 AM')
        ->not->toContain('11:15 AM');

    $this->post('/status', [
        'ref_no' => 'DCD-2026-00099',
        'email' => 'datesonly@example.com',
    ])->assertRedirect(route('status.show', $req));

    $this->withSession(['locale' => 'en'])
        ->get(route('status.show', $req))
        ->assertOk()
        ->assertSee('16 Dec 2026')
        ->assertDontSee('11:00 AM')
        ->assertDontSee('11:15 AM');
});
