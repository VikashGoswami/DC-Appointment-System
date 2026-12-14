@php
    $locale = $appointmentRequest->locale ?? 'hi';
    $appt = $appointmentRequest->appointment;
@endphp
<x-mail-layout :locale="$locale">
    <p style="margin:0 0 12px;">{{ __('booking.mail.greeting', ['name' => $appointmentRequest->name], $locale) }}</p>
    <p style="margin:0 0 16px;">{{ __('booking.mail.approved_body', [], $locale) }}</p>

    @if ($appt)
        <div style="background-color:#ECF7F1;border:1px solid #1E7B4A;border-radius:8px;padding:16px;margin-bottom:16px;">
            <div style="font-size:13px;color:#1E7B4A;font-weight:700;margin-bottom:6px;">
                {{ __('booking.statuses.approved', [], $locale) }} — {{ $appointmentRequest->ref_no }}
            </div>
            <p style="margin:4px 0;"><strong>{{ __('booking.status.date_time_label', [], $locale) }}:</strong>
                {{ \App\Support\DateHelper::formatDate($appt->slot_date, $locale) }},
                {{ \App\Support\DateHelper::formatSlotRange($appt->start_time, $appt->end_time) }}
            </p>
            <p style="margin:4px 0;"><strong>{{ $appointmentRequest->meeting_type->label($locale) }}</strong></p>

            @if ($appt->meeting_type === \App\Enums\MeetingType::InPerson)
                @if ($appt->location)
                    <p style="margin:4px 0;"><strong>{{ __('booking.status.location_label', [], $locale) }}:</strong> {{ $appt->location }}</p>
                @endif
                @if ($appt->token_no)
                    <p style="margin:4px 0;"><strong>{{ __('booking.status.token_label', [], $locale) }}:</strong> {{ $appt->token_no }}</p>
                @endif
                <p style="margin:10px 0 0;font-size:13px;color:#1B2433;">{{ __('booking.status.approved_in_person_note', [], $locale) }}</p>
            @else
                @if ($appt->meeting_link)
                    <p style="margin:10px 0 4px;">
                        <a href="{{ $appt->meeting_link }}" style="display:inline-block;background-color:#12305A;color:#FFFFFF;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:8px;">
                            {{ __('booking.status.join_btn', [], $locale) }}
                        </a>
                    </p>
                    <p style="margin:4px 0;font-size:12px;color:#36445C;word-break:break-all;">{{ $appt->meeting_link }}</p>
                @endif
                <p style="margin:8px 0 0;font-size:13px;color:#1B2433;">{{ __('booking.status.approved_video_note', [], $locale) }}</p>
            @endif
        </div>
    @endif

    <p style="margin:0;">
        <a href="{{ route('status.index') }}" style="color:#12305A;font-weight:600;">{{ __('booking.status.lookup_btn', [], $locale) }}</a>
    </p>
</x-mail-layout>
