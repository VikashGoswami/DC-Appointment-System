<?php

use App\Mail\OtpMail;
use App\Models\EmailOtp;
use App\Services\OtpException;
use App\Services\OtpService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;

it('sends hashed OTP and verifies token bound to email', function (): void {
    Mail::fake();

    $service = app(OtpService::class);
    $record = $service->send('Citizen@Example.COM', '127.0.0.1');

    expect($record->email)->toBe('citizen@example.com')
        ->and($record->otp_hash)->not->toBeEmpty();

    Mail::assertQueued(OtpMail::class, function (OtpMail $mail) use ($service): bool {
        $token = $service->verify('citizen@example.com', $mail->otpCode);

        return $service->validateVerificationToken($token, 'CITIZEN@example.com')
            && ! $service->validateVerificationToken($token, 'other@example.com');
    });
});

it('enforces resend cooldown and max 3 invalid attempts', function (): void {
    Mail::fake();

    $service = app(OtpService::class);
    $service->send('user@example.com', '127.0.0.1');

    expect(fn () => $service->send('user@example.com', '127.0.0.1'))
        ->toThrow(OtpException::class);

    // Replace hash with known OTP for attempt testing
    $otpRow = EmailOtp::query()->latest('id')->firstOrFail();
    $otpRow->update(['otp_hash' => Hash::make('123456')]);

    expect(fn () => $service->verify('user@example.com', '000000'))->toThrow(OtpException::class);
    expect(fn () => $service->verify('user@example.com', '000000'))->toThrow(OtpException::class);
    expect(fn () => $service->verify('user@example.com', '000000'))->toThrow(OtpException::class);

    // Now even the right OTP fails because the record was invalidated after 3 tries
    expect(fn () => $service->verify('user@example.com', '123456'))->toThrow(OtpException::class);
});

it('rejects expired OTP', function (): void {
    EmailOtp::query()->create([
        'email' => 'late@example.com',
        'otp_hash' => Hash::make('654321'),
        'attempts' => 0,
        'expires_at' => now()->subMinute(),
    ]);

    $service = app(OtpService::class);
    expect(fn () => $service->verify('late@example.com', '654321'))
        ->toThrow(OtpException::class);
});
