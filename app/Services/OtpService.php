<?php

namespace App\Services;

use App\Mail\OtpMail;
use App\Models\EmailOtp;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OtpService
{
    public function send(string $email, ?string $ipAddress = null): EmailOtp
    {
        $normalized = $this->normalizeEmail($email);

        $cooldownSeconds = (int) config('booking.otp.resend_cooldown_seconds', 60);
        $latest = EmailOtp::query()
            ->where('email', $normalized)
            ->latest('id')
            ->first();

        if ($latest !== null) {
            $elapsed = (int) $latest->created_at->diffInSeconds(now());
            if ($elapsed < $cooldownSeconds) {
                $retryAfter = max(1, $cooldownSeconds - $elapsed);

                throw new OtpException(
                    __('booking.otp.cooldown', ['seconds' => $retryAfter]),
                    'cooldown',
                    retryAfter: $retryAfter,
                );
            }
        }

        $hourlyEmailCount = EmailOtp::query()
            ->where('email', $normalized)
            ->where('created_at', '>=', now()->subHour())
            ->count();

        if ($hourlyEmailCount >= 5) {
            throw new OtpException(
                __('booking.otp.rate_limited'),
                'email_hourly_limit',
                retryAfter: 3600,
            );
        }

        if ($ipAddress !== null && $ipAddress !== '') {
            $hourlyIpCount = EmailOtp::query()
                ->where('ip_address', $ipAddress)
                ->where('created_at', '>=', now()->subHour())
                ->count();

            if ($hourlyIpCount >= 20) {
                throw new OtpException(
                    __('booking.otp.rate_limited'),
                    'ip_hourly_limit',
                    retryAfter: 3600,
                );
            }
        }

        $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        $ttlMinutes = (int) config('booking.otp.ttl_minutes', 5);

        $record = EmailOtp::query()->create([
            'email' => $normalized,
            'otp_hash' => Hash::make($code),
            'attempts' => 0,
            'expires_at' => now()->addMinutes($ttlMinutes),
            'ip_address' => $ipAddress,
        ]);

        if (config('booking.otp.log_fallback') === true && app()->environment('local')) {
            Log::info('OTP fallback (local testing only)', [
                'email' => $normalized,
                'otp' => $code,
            ]);
        }

        Mail::to($normalized)->queue(new OtpMail($code, $ttlMinutes, app()->getLocale()));

        return $record;
    }

    public function verify(string $email, string $otp): string
    {
        $normalized = $this->normalizeEmail($email);
        $maxAttempts = (int) config('booking.otp.max_attempts', 3);

        $record = EmailOtp::query()
            ->where('email', $normalized)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if ($record === null) {
            throw new OtpException(
                __('booking.otp.expired'),
                'expired_or_missing',
            );
        }

        if ($record->attempts >= $maxAttempts) {
            $record->update(['expires_at' => now()]);

            throw new OtpException(
                __('booking.otp.too_many_attempts'),
                'too_many_attempts',
            );
        }

        $record->increment('attempts');
        $record->refresh();

        if (! Hash::check(trim($otp), $record->otp_hash)) {
            $remaining = max(0, $maxAttempts - $record->attempts);
            if ($remaining === 0) {
                $record->update(['expires_at' => now()]);

                throw new OtpException(
                    __('booking.otp.too_many_attempts'),
                    'too_many_attempts',
                );
            }

            throw new OtpException(
                __('booking.otp.invalid', ['remaining' => $remaining]),
                'invalid',
                remainingAttempts: $remaining,
            );
        }

        $record->update(['verified_at' => now()]);

        return $this->issueVerificationToken($normalized);
    }

    public function issueVerificationToken(string $email): string
    {
        $normalized = $this->normalizeEmail($email);
        $ttlMinutes = (int) config('booking.otp.token_ttl_minutes', 10);

        $payload = json_encode([
            'purpose' => 'otp_verified',
            'email' => $normalized,
            'exp' => now()->addMinutes($ttlMinutes)->timestamp,
        ], JSON_THROW_ON_ERROR);

        return Crypt::encryptString($payload);
    }

    public function validateVerificationToken(?string $token, string $email): bool
    {
        if ($token === null || $token === '') {
            return false;
        }

        try {
            $decrypted = Crypt::decryptString($token);
            /** @var mixed $data */
            $data = json_decode($decrypted, true, 512, JSON_THROW_ON_ERROR);
        } catch (\Throwable) {
            return false;
        }

        if (! is_array($data)) {
            return false;
        }

        if (($data['purpose'] ?? null) !== 'otp_verified') {
            return false;
        }

        if (($data['email'] ?? null) !== $this->normalizeEmail($email)) {
            return false;
        }

        $exp = (int) ($data['exp'] ?? 0);

        return $exp >= now()->timestamp;
    }

    public function normalizeEmail(string $email): string
    {
        return mb_strtolower(trim($email));
    }
}
