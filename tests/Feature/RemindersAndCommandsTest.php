<?php

use App\Enums\ProposalResponse;
use App\Enums\RequestStatus;
use App\Mail\ReminderMail;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\EmailOtp;
use App\Models\SlotProposal;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

beforeEach(function (): void {
    CarbonImmutable::setTestNow(CarbonImmutable::parse('2026-12-14 17:00:00', 'Asia/Kolkata'));
});

afterEach(function (): void {
    CarbonImmutable::setTestNow();
});

it('sends 1-day and 2-hour reminders idempotently', function (): void {
    Mail::fake();

    $req1d = AppointmentRequest::factory()->create(['status' => RequestStatus::Approved]);
    $appt1d = Appointment::factory()->create([
        'appointment_request_id' => $req1d->id,
        'slot_date' => '2026-12-15',
        'start_time' => '11:00:00',
        'end_time' => '11:15:00',
    ]);

    $this->artisan('reminders:send-1d')->assertSuccessful();
    $this->artisan('reminders:send-1d')->assertSuccessful();

    Mail::assertQueued(ReminderMail::class, 1);
    expect($appt1d->fresh()->reminded_1d_at)->not->toBeNull();

    // 2h reminder test
    Mail::fake();
    $req2h = AppointmentRequest::factory()->create(['status' => RequestStatus::Approved]);
    $appt2h = Appointment::factory()->create([
        'appointment_request_id' => $req2h->id,
        'slot_date' => '2026-12-14',
        'start_time' => '19:00:00',
        'end_time' => '19:15:00',
    ]);

    $this->artisan('reminders:send-2h')->assertSuccessful();
    $this->artisan('reminders:send-2h')->assertSuccessful();

    Mail::assertQueued(ReminderMail::class, 1);
    expect($appt2h->fresh()->reminded_2h_at)->not->toBeNull();
});

it('expires unresponded proposals and prunes old OTPs', function (): void {
    $req = AppointmentRequest::factory()->create(['status' => RequestStatus::RescheduleSuggested]);
    $proposal = SlotProposal::query()->create([
        'appointment_request_id' => $req->id,
        'meeting_type' => $req->meeting_type,
        'slot_date' => '2026-12-18',
        'start_time' => '11:00:00',
        'end_time' => '11:15:00',
        'reason' => 'Test expiry',
        'token' => 'expired-token-123456',
        'response' => ProposalResponse::Pending,
        'expires_at' => now()->subMinute(),
    ]);

    $this->artisan('proposals:expire')->assertSuccessful();

    expect($proposal->fresh()->response)->toBe(ProposalResponse::Expired)
        ->and($req->fresh()->status)->toBe(RequestStatus::Pending);

    $oldOtp = EmailOtp::query()->create([
        'email' => 'old@example.com',
        'otp_hash' => Hash::make('123456'),
        'expires_at' => now()->subDays(2),
    ]);
    $oldOtp->forceFill(['created_at' => now()->subDays(2)])->save();

    $this->artisan('otp:prune')->assertSuccessful();
    expect(EmailOtp::query()->whereKey($oldOtp->id)->exists())->toBeFalse();
});
