<x-mail-layout :locale="$mailLocale">
    <p style="margin:0 0 16px;">{{ __('booking.mail.otp_body', ['code' => $otpCode, 'minutes' => $ttlMinutes], $mailLocale) }}</p>
    <div style="background-color:#E8EEF7;border:1px solid #12305A;border-radius:8px;padding:16px;text-align:center;font-size:28px;font-weight:700;letter-spacing:6px;color:#12305A;">
        {{ $otpCode }}
    </div>
</x-mail-layout>
