@php
    $locale = $appointmentRequest->locale ?? 'hi';
@endphp
<x-mail-layout :locale="$locale">
    <p style="margin:0 0 12px;">{{ __('booking.mail.greeting', ['name' => $appointmentRequest->name], $locale) }}</p>
    <p style="margin:0 0 16px;">{{ __('booking.mail.received_body', ['ref' => $appointmentRequest->ref_no], $locale) }}</p>

    <div style="background-color:#E8EEF7;border-radius:8px;padding:14px 16px;margin-bottom:16px;">
        <div style="font-size:12px;color:#36445C;">{{ __('booking.confirmation.ref_label', [], $locale) }}</div>
        <div style="font-size:22px;font-weight:700;color:#12305A;">{{ $appointmentRequest->ref_no }}</div>
        <div style="font-size:13px;color:#36445C;margin-top:6px;">
            {{ $appointmentRequest->meeting_type->label($locale) }}
            @if ($appointmentRequest->purpose)
                &middot; {{ $appointmentRequest->purpose->localizedName($locale) }}
            @endif
        </div>
    </div>

    <p style="margin:0 0 8px;font-weight:600;">{{ __('booking.status.preferences_heading', [], $locale) }}</p>
    <ul style="margin:0 0 16px;padding-left:18px;">
        @foreach ($appointmentRequest->preferences as $pref)
            <li style="margin-bottom:4px;">
                {{ \App\Support\DateHelper::formatDate($pref->preferred_date, $locale) }}
                ({{ \App\Support\DateHelper::formatSlotRange($pref->preferred_start, $pref->preferred_end) }})
            </li>
        @endforeach
    </ul>

    <p style="margin:16px 0 0;">
        <a href="{{ route('status.index') }}" style="display:inline-block;background-color:#E07B00;color:#1B2433;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:8px;">
            {{ __('booking.status.lookup_btn', [], $locale) }}
        </a>
    </p>
</x-mail-layout>
