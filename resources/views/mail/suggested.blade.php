@php
    $locale = $appointmentRequest->locale ?? 'hi';
    $signedUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
        'proposal.show',
        $proposal->expires_at,
        ['token' => $proposal->token]
    );
@endphp
<x-mail-layout :locale="$locale">
    <p style="margin:0 0 12px;">{{ __('booking.mail.greeting', ['name' => $appointmentRequest->name], $locale) }}</p>
    <p style="margin:0 0 16px;">{{ __('booking.mail.suggested_body', ['ref' => $appointmentRequest->ref_no], $locale) }}</p>

    <div style="background-color:#FFF1DC;border:1px solid #8A4B00;border-radius:8px;padding:16px;margin-bottom:16px;">
        <div style="font-size:13px;color:#8A4B00;font-weight:700;margin-bottom:6px;">
            {{ __('booking.proposal.suggested_slot', [], $locale) }}
        </div>
        <p style="margin:4px 0;font-size:16px;font-weight:700;">
            {{ \App\Support\DateHelper::formatDate($proposal->slot_date, $locale) }}
            ({{ \App\Support\DateHelper::formatSlotRange($proposal->start_time, $proposal->end_time) }})
        </p>
        @if ($proposal->reason)
            <p style="margin:8px 0 0;"><strong>{{ __('booking.proposal.reason_label', [], $locale) }}:</strong> {{ $proposal->reason }}</p>
        @endif
    </div>

    <p style="margin:16px 0 0;">
        <a href="{{ $signedUrl }}" style="display:inline-block;background-color:#E07B00;color:#1B2433;text-decoration:none;font-weight:700;padding:12px 20px;border-radius:8px;">
            {{ __('booking.status.view_proposal_btn', [], $locale) }}
        </a>
    </p>
</x-mail-layout>
