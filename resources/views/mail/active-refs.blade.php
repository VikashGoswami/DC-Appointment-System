<x-mail-layout :locale="$mailLocale">
    <p style="margin:0 0 12px;">{{ __('booking.mail.ref_list_body', [], $mailLocale) }}</p>
    <ul style="margin:0 0 16px;padding-left:18px;">
        @foreach ($requests as $item)
            <li style="margin-bottom:6px;">
                <strong>{{ $item->ref_no }}</strong> — {{ $item->status->label($mailLocale) }}
                ({{ $item->meeting_type->label($mailLocale) }})
            </li>
        @endforeach
    </ul>
    <p style="margin:0;">
        <a href="{{ route('status.index') }}" style="display:inline-block;background-color:#E07B00;color:#1B2433;text-decoration:none;font-weight:700;padding:10px 18px;border-radius:8px;">
            {{ __('booking.status.lookup_btn', [], $mailLocale) }}
        </a>
    </p>
</x-mail-layout>
