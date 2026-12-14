@php
    $locale = $appointmentRequest->locale ?? 'hi';
@endphp
<x-mail-layout :locale="$locale">
    <p style="margin:0 0 12px;">{{ __('booking.mail.greeting', ['name' => $appointmentRequest->name], $locale) }}</p>
    <p style="margin:0 0 16px;">{{ __('booking.mail.rejected_body', ['ref' => $appointmentRequest->ref_no], $locale) }}</p>

    @if ($appointmentRequest->rejection_reason)
        <div style="background-color:#FDF2F2;border:1px solid #B3261E;border-radius:8px;padding:14px 16px;margin-bottom:16px;">
            <div style="font-size:13px;color:#B3261E;font-weight:700;">{{ __('booking.status.rejection_reason_label', [], $locale) }}</div>
            <p style="margin:6px 0 0;">{{ $appointmentRequest->rejection_reason }}</p>
        </div>
    @endif
</x-mail-layout>
