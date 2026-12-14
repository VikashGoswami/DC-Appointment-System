@php
    $locale = $appointmentRequest->locale ?? 'hi';
@endphp
<x-mail-layout :locale="$locale">
    <p style="margin:0 0 12px;">{{ __('booking.mail.greeting', ['name' => $appointmentRequest->name], $locale) }}</p>
    <p style="margin:0 0 16px;">{{ __('booking.mail.cancelled_body', ['ref' => $appointmentRequest->ref_no], $locale) }}</p>

    @if ($appointmentRequest->cancellation_reason)
        <p style="margin:0 0 16px;">{{ $appointmentRequest->cancellation_reason }}</p>
    @endif
</x-mail-layout>
