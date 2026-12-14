<?php

use App\Enums\MeetingType;
use App\Enums\PreferenceState;
use App\Enums\ProposalResponse;
use App\Enums\RequestStatus;
use App\Mail\ApprovedMail;
use App\Mail\CancelledMail;
use App\Mail\RejectedMail;
use App\Mail\SuggestedMail;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\AuditLog;
use App\Models\Purpose;
use App\Models\RequestPreference;
use App\Models\SlotRule;
use App\Models\User;
use App\Services\AppointmentDecisionService;
use App\Services\BookingException;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;

beforeEach(function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 09:00:00', 'Asia/Kolkata'));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('approves a preference, releases other preferences, writes audit log, and blocks double booking', function (): void {
    Mail::fake();

    $admin = User::factory()->superAdmin()->create();
    $purpose = Purpose::factory()->create();

    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 4,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);

    $req1 = AppointmentRequest::factory()->create(['purpose_id' => $purpose->id]);
    $pref1 = RequestPreference::factory()->create([
        'appointment_request_id' => $req1->id,
        'priority' => 1,
        'preferred_date' => '2026-12-16',
        'preferred_start' => '11:00:00',
        'preferred_end' => '11:15:00',
    ]);
    $pref2 = RequestPreference::factory()->create([
        'appointment_request_id' => $req1->id,
        'priority' => 2,
        'preferred_date' => '2026-12-17',
        'preferred_start' => '11:00:00',
        'preferred_end' => '11:15:00',
    ]);

    $service = app(AppointmentDecisionService::class);
    $appt = $service->approve(
        request: $req1,
        slotDate: '2026-12-16',
        startTime: '11:00:00',
        endTime: '11:15:00',
        actor: $admin,
        preferenceId: $pref1->id,
    );

    expect($appt->slot_date->format('Y-m-d'))->toBe('2026-12-16')
        ->and($req1->fresh()->status)->toBe(RequestStatus::Approved)
        ->and($pref1->fresh()->state)->toBe(PreferenceState::Accepted)
        ->and($pref2->fresh()->state)->toBe(PreferenceState::Released);

    Mail::assertQueued(ApprovedMail::class);
    expect(AuditLog::query()->where('appointment_request_id', $req1->id)->where('action', 'approved')->exists())->toBeTrue();

    // Second request trying to approve the same slot fails
    $req2 = AppointmentRequest::factory()->create(['purpose_id' => $purpose->id]);
    expect(fn () => $service->approve($req2, '2026-12-16', '11:00:00', '11:15:00', $admin))
        ->toThrow(BookingException::class);

    // Cancelling req1 frees the slot so req2 can now be approved for it
    $service->cancel($req1->fresh(), 'admin', $admin, 'Rescheduled');
    Mail::assertQueued(CancelledMail::class);
    expect($req1->fresh()->status)->toBe(RequestStatus::Cancelled);

    $appt2 = $service->approve($req2, '2026-12-16', '11:00:00', '11:15:00', $admin);
    expect($appt2->appointment_request_id)->toBe($req2->id);
});

it('handles suggest alternative, signed URL accept, and decline flows', function (): void {
    Mail::fake();

    $admin = User::factory()->superAdmin()->create();
    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);

    $service = app(AppointmentDecisionService::class);
    $req = AppointmentRequest::factory()->create();

    $proposal = $service->suggest($req, '2026-12-16', '11:20:00', '11:35:00', 'Morning DC tour', $admin);
    expect($req->fresh()->status)->toBe(RequestStatus::RescheduleSuggested);
    Mail::assertQueued(SuggestedMail::class);

    $showUrl = URL::temporarySignedRoute('proposal.show', $proposal->expires_at, ['token' => $proposal->token]);
    $this->get($showUrl)->assertOk()->assertSee($req->ref_no);

    $respondUrl = URL::temporarySignedRoute('proposal.respond', $proposal->expires_at, ['token' => $proposal->token]);
    $this->post($respondUrl, ['decision' => 'accept'])->assertRedirect();

    expect($proposal->fresh()->response)->toBe(ProposalResponse::Accepted)
        ->and($req->fresh()->status)->toBe(RequestStatus::Approved)
        ->and($req->fresh()->appointment)->not->toBeNull();

    // Test decline flow on another request
    $req2 = AppointmentRequest::factory()->create();
    $proposal2 = $service->suggest($req2, '2026-12-16', '11:40:00', '11:55:00', 'Try afternoon', $admin);
    $respondUrl2 = URL::temporarySignedRoute('proposal.respond', $proposal2->expires_at, ['token' => $proposal2->token]);

    $this->post($respondUrl2, [
        'decision' => 'decline',
        'decline_note' => 'Not in town',
    ])->assertRedirect();

    expect($proposal2->fresh()->response)->toBe(ProposalResponse::Declined)
        ->and($req2->fresh()->status)->toBe(RequestStatus::Pending);
});

it('rejects requests with required reason and enforces valid state transitions', function (): void {
    Mail::fake();

    $admin = User::factory()->superAdmin()->create();
    $service = app(AppointmentDecisionService::class);
    $req = AppointmentRequest::factory()->create();

    expect(fn () => $service->reject($req, '   ', $admin))->toThrow(BookingException::class);

    $service->reject($req, 'Please contact circle office first.', $admin);
    Mail::assertQueued(RejectedMail::class);
    expect($req->fresh()->status)->toBe(RequestStatus::Rejected);

    // Final status cannot transition to approved
    expect(fn () => $service->approve($req->fresh(), '2026-12-16', '11:00:00', '11:15:00', $admin))
        ->toThrow(BookingException::class);
});

it('allows staff to forward a free slot or rejection reason to super admin', function (): void {
    Mail::fake();

    $staff = User::factory()->staff()->create();
    $admin = User::factory()->superAdmin()->create();

    SlotRule::factory()->create([
        'meeting_type' => MeetingType::InPerson,
        'weekday' => 3,
        'start_time' => '11:00:00',
        'end_time' => '12:00:00',
        'duration_min' => 15,
        'buffer_min' => 5,
    ]);

    $service = app(AppointmentDecisionService::class);
    $req1 = AppointmentRequest::factory()->create();

    $service->recommendApproval($req1, '2026-12-16', '11:00:00', '11:15:00', $staff, note: 'Slot verified by clerk');
    expect($req1->fresh()->staff_recommendation)->toBe('approve')
        ->and($req1->fresh()->recommended_by)->toBe($staff->id)
        ->and($req1->fresh()->status)->toBe(RequestStatus::Pending);

    $req2 = AppointmentRequest::factory()->create();
    expect(fn () => $service->recommendRejection($req2, '   ', $staff))->toThrow(BookingException::class);

    $service->recommendRejection($req2, 'Incomplete application details.', $staff);
    expect($req2->fresh()->staff_recommendation)->toBe('reject')
        ->and($req2->fresh()->recommended_reason)->toBe('Incomplete application details.');

    $service->reject($req2->fresh(), $req2->fresh()->recommended_reason, $admin);
    expect($req2->fresh()->status)->toBe(RequestStatus::Rejected);
});

it('allows staff and super admin to edit preference time slots and prevents overlap with booked slots', function (): void {
    $staff = User::factory()->staff()->create();
    $admin = User::factory()->superAdmin()->create();

    $req1 = AppointmentRequest::factory()->create();
    $pref1 = RequestPreference::factory()->create([
        'appointment_request_id' => $req1->id,
        'priority' => 1,
        'preferred_date' => '2026-12-16',
        'preferred_start' => '11:00:00',
        'preferred_end' => '11:15:00',
    ]);

    $service = app(AppointmentDecisionService::class);
    $service->updatePreferenceSlot($pref1, '12:00', '12:15', $staff);

    expect($pref1->fresh()->preferred_start)->toBe('12:00:00')
        ->and($pref1->fresh()->preferred_end)->toBe('12:15:00')
        ->and(AuditLog::query()->where('appointment_request_id', $req1->id)->where('action', 'preference_slot_updated')->exists())->toBeTrue();

    // Book 11:20-11:35 for another request
    $otherReq = AppointmentRequest::factory()->create();
    Appointment::factory()->create([
        'appointment_request_id' => $otherReq->id,
        'slot_date' => '2026-12-16',
        'start_time' => '11:20:00',
        'end_time' => '11:35:00',
    ]);

    // Super admin cannot edit pref1 to an already booked slot
    expect(fn () => $service->updatePreferenceSlot($pref1->fresh(), '11:20', '11:35', $admin))
        ->toThrow(BookingException::class);
});
