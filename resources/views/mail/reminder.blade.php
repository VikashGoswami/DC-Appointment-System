@php
    $req = $appointment->appointmentRequest;
    $locale = $req->locale ?? 'hi';
@endphp
<x-mail-layout :locale="$locale">
    <p style="margin:0 0 12px;">{{ __('booking.mail.greeting', ['name' => $req->name], $locale) }}</p>
    <p style="margin:0 0 16px;">{{ __('booking.mail.reminder_body', ['ref' => $req->ref_no], $locale) }}</p>

    <div style="background-color:#E8EEF7;border-radius:8px;padding:14px 16px;margin-bottom:16px;">
        <p style="margin:4px 0;"><strong>{{ __('booking.status.date_time_label', [], $locale) }}:</strong>
            {{ \App\Support\DateHelper::formatDate($appointment->slot_date, $locale) }},
            {{ \App\Support\DateHelper::formatSlotRange($appointment->start_time, $appointment->end_time) }}
        </p>
        @if ($appointment->meeting_type === \App\Enums\MeetingType::InPerson)
            @if ($appointment->location)
                <p style="margin:4px 0;"><strong>{{ __('booking.status.location_label', [], $locale) }}:</strong> {{ $appointment->location }}</p>
            @endif
            @if ($appointment->token_no)
                <p style="margin:4px 0;"><strong>{{ __('booking.status.token_label', [], $locale) }}:</strong> {{ $appointment->token_no }}</p>
            @endif
            <p style="margin:8px 0 0;font-size:13px;">{{ __('booking.status.approved_in_person_note', [], $locale) }}</p>
        @else
            @if ($appointment->meeting_link)
                <p style="margin:8px 0 0;">
                    <a href="{{ $appointment->meeting_link }}" style="display:inline-block;background-color:#12305A;color:#FFFFFF;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:8px;">
                        {{ __('booking.status.join_btn', [], $locale) }}
                    </a>
                </p>
            @endif
            <p style="margin:8px 0 0;font-size:13px;">{{ __('booking.status.approved_video_note', [], $locale) }}</p>
        @endif
    </div>
</x-mail-layout>
