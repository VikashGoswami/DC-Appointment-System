@extends('layouts.public')

@section('title', $appointmentRequest->ref_no.' — '.__('booking.status.lookup_title'))

@section('content')
@php
    $locale = app()->getLocale();
    $status = $appointmentRequest->status;
    $appt = $appointmentRequest->appointment;
    $proposal = $appointmentRequest->latestProposal;

    $stepIndex = match ($status) {
        \App\Enums\RequestStatus::Pending, \App\Enums\RequestStatus::RescheduleSuggested => 2,
        \App\Enums\RequestStatus::Approved => 3,
        \App\Enums\RequestStatus::Completed => 4,
        default => 2,
    };

    $canCancel = false;
    $pastCutoff = false;
    if (in_array($status, [\App\Enums\RequestStatus::Pending, \App\Enums\RequestStatus::RescheduleSuggested], true)) {
        $canCancel = true;
    } elseif ($status === \App\Enums\RequestStatus::Approved && $appt !== null) {
        $cutoffHours = (int) config('booking.cancel_cutoff_hours', 2);
        if (now('Asia/Kolkata')->lessThanOrEqualTo($appt->startDateTime()->subHours($cutoffHours))) {
            $canCancel = true;
        } else {
            $pastCutoff = true;
        }
    }
@endphp

<div class="max-w-[680px] mx-auto px-4 py-8 space-y-6">
    @if (session('status_message'))
        <div role="status" class="bg-[#ECF7F1] border border-success text-success rounded-xl p-4 text-sm font-semibold">
            {{ session('status_message') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="bg-[#FDF2F2] border border-danger text-danger rounded-xl p-4 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white border border-border-subtle rounded-xl p-5 sm:p-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div>
                <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ __('booking.confirmation.ref_label') }}</p>
                <h1 class="text-2xl font-bold text-navy mt-0.5">{{ $appointmentRequest->ref_no }}</h1>
            </div>
            @php
                $badgeClasses = match ($status) {
                    \App\Enums\RequestStatus::Approved, \App\Enums\RequestStatus::Completed => 'bg-[#ECF7F1] text-success border-success',
                    \App\Enums\RequestStatus::Pending, \App\Enums\RequestStatus::RescheduleSuggested => 'bg-warning-bg text-warning-text border-warning-text/30',
                    \App\Enums\RequestStatus::Rejected, \App\Enums\RequestStatus::NoShow => 'bg-[#FDF2F2] text-danger border-danger',
                    \App\Enums\RequestStatus::Cancelled => 'bg-gray-100 text-muted border-border-subtle',
                };
            @endphp
            <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg border text-sm font-bold {{ $badgeClasses }}">
                @if (in_array($status, [\App\Enums\RequestStatus::Approved, \App\Enums\RequestStatus::Completed], true))
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5"/></svg>
                @elseif (in_array($status, [\App\Enums\RequestStatus::Rejected, \App\Enums\RequestStatus::NoShow], true))
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
                @else
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z"/></svg>
                @endif
                <span>{{ $status->label($locale) }}</span>
            </span>
        </div>

        {{-- Vertical Timeline --}}
        @if (! in_array($status, [\App\Enums\RequestStatus::Rejected, \App\Enums\RequestStatus::Cancelled, \App\Enums\RequestStatus::NoShow], true))
            <ol class="mt-6 space-y-3 border-l-2 border-border-subtle pl-5 ml-2">
                @foreach ([
                    1 => __('booking.status.timeline_submitted'),
                    2 => __('booking.status.timeline_review'),
                    3 => __('booking.status.timeline_confirmed'),
                    4 => __('booking.status.timeline_completed'),
                ] as $stepNum => $label)
                    @php
                        $done = $stepIndex >= $stepNum;
                        $current = $stepIndex === $stepNum;
                    @endphp
                    <li class="relative">
                        <span class="absolute -left-[27px] top-0.5 w-4 h-4 rounded-full border-2 {{ $done ? 'bg-navy border-navy' : 'bg-white border-border-subtle' }}" aria-hidden="true"></span>
                        <span class="text-sm {{ $current ? 'font-bold text-navy' : ($done ? 'font-medium text-ink' : 'text-muted') }}">
                            {{ $label }}
                        </span>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>

    {{-- Decision card --}}
    @if ($status === \App\Enums\RequestStatus::Approved && $appt !== null)
        <div class="bg-[#ECF7F1] border border-success rounded-xl p-5 space-y-3">
            <h2 class="text-lg font-bold text-success">{{ __('booking.statuses.approved') }}</h2>
            <p class="text-base font-semibold text-ink">
                {{ __('booking.status.date_time_label') }}:
                {{ \App\Support\DateHelper::formatDate($appt->slot_date, $locale) }},
                {{ \App\Support\DateHelper::formatSlotRange($appt->start_time, $appt->end_time) }}
            </p>

            @if ($appt->meeting_type === \App\Enums\MeetingType::InPerson)
                @if ($appt->location)
                    <p class="text-sm text-ink"><strong>{{ __('booking.status.location_label') }}:</strong> {{ $appt->location }}</p>
                @endif
                @if ($appt->token_no)
                    <p class="text-sm text-ink"><strong>{{ __('booking.status.token_label') }}:</strong> {{ $appt->token_no }}</p>
                @endif
                <p class="text-sm font-medium text-ink pt-1">{{ __('booking.status.approved_in_person_note') }}</p>
            @else
                @if ($appt->isVideoJoinActive())
                    <div class="pt-1">
                        <a href="{{ $appt->meeting_link }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center justify-center min-h-[48px] px-6 py-3 rounded-lg bg-navy hover:bg-navy-dark text-white font-bold text-base">
                            {{ __('booking.status.join_btn') }}
                        </a>
                    </div>
                @else
                    <p class="text-sm font-medium text-navy bg-white/80 rounded-lg px-3.5 py-2.5 border border-success/30">
                        {{ __('booking.status.join_wait_note') }}
                    </p>
                @endif
                <p class="text-sm text-ink">{{ __('booking.status.approved_video_note') }}</p>
            @endif
        </div>
    @elseif ($status === \App\Enums\RequestStatus::RescheduleSuggested && $proposal !== null && $proposal->isPending())
        @php
            $proposalUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('proposal.show', $proposal->expires_at, ['token' => $proposal->token]);
        @endphp
        <div class="bg-warning-bg border border-warning-text/40 rounded-xl p-5 space-y-3">
            <h2 class="text-lg font-bold text-warning-text">{{ __('booking.proposal.title') }}</h2>
            <p class="text-base font-semibold text-ink">
                {{ \App\Support\DateHelper::formatDate($proposal->slot_date, $locale) }},
                {{ \App\Support\DateHelper::formatSlotRange($proposal->start_time, $proposal->end_time) }}
            </p>
            @if ($proposal->reason)
                <p class="text-sm text-ink"><strong>{{ __('booking.proposal.reason_label') }}:</strong> {{ $proposal->reason }}</p>
            @endif
            <a href="{{ $proposalUrl }}"
               class="inline-flex items-center justify-center min-h-[48px] px-5 py-2.5 rounded-lg bg-saffron hover:bg-saffron-dark text-ink font-bold text-sm">
                {{ __('booking.status.view_proposal_btn') }}
            </a>
        </div>
    @elseif ($status === \App\Enums\RequestStatus::Rejected && $appointmentRequest->rejection_reason)
        <div class="bg-[#FDF2F2] border border-danger rounded-xl p-5 space-y-1.5">
            <h2 class="text-base font-bold text-danger">{{ __('booking.status.rejection_reason_label') }}</h2>
            <p class="text-sm text-ink">{{ $appointmentRequest->rejection_reason }}</p>
        </div>
    @endif

    {{-- Summary + Preferences --}}
    <div class="bg-white border border-border-subtle rounded-xl p-5 space-y-4">
        <h2 class="text-lg font-bold text-navy">{{ __('booking.status.summary_heading') }}</h2>
        <dl class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-sm">
            <div>
                <dt class="text-muted text-xs">{{ __('booking.form.name_label') }}</dt>
                <dd class="font-semibold text-ink">{{ $appointmentRequest->name }}</dd>
            </div>
            <div>
                <dt class="text-muted text-xs">{{ __('booking.form.step_meeting_type') }}</dt>
                <dd class="font-semibold text-ink">{{ $appointmentRequest->meeting_type->label($locale) }}</dd>
            </div>
            <div>
                <dt class="text-muted text-xs">{{ __('booking.form.purpose_label') }}</dt>
                <dd class="font-semibold text-ink">{{ $appointmentRequest->purpose?->localizedName($locale) }}</dd>
            </div>
            <div>
                <dt class="text-muted text-xs">{{ __('booking.form.description_label') }}</dt>
                <dd class="text-ink">{{ $appointmentRequest->description }}</dd>
            </div>
        </dl>

        <div class="pt-3 border-t border-border-subtle">
            <h3 class="text-sm font-bold text-navy mb-2">{{ __('booking.status.preferences_heading') }}</h3>
            <ul class="space-y-2 text-sm">
                @foreach ($appointmentRequest->preferences as $pref)
                    <li class="flex flex-wrap items-center justify-between gap-2 bg-cream px-3.5 py-2.5 rounded-lg border border-border-subtle">
                        <span class="font-medium text-ink">
                            {{ $pref->priority }}. {{ \App\Support\DateHelper::formatDate($pref->preferred_date, $locale) }}
                            ({{ \App\Support\DateHelper::formatSlotRange($pref->preferred_start, $pref->preferred_end) }})
                        </span>
                        <span class="text-xs font-semibold text-muted">{{ $pref->state->label($locale) }}</span>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>

    {{-- Cancel section --}}
    @if ($canCancel)
        <div class="bg-white border border-border-subtle rounded-xl p-5" x-data="{ confirmCancel: false }">
            <button type="button" x-show="!confirmCancel" @click="confirmCancel = true"
                    class="min-h-[44px] px-4 py-2 rounded-lg border border-danger text-danger hover:bg-[#FDF2F2] text-sm font-semibold">
                {{ __('booking.status.cancel_btn') }}
            </button>

            <form method="POST" action="{{ route('status.cancel', $appointmentRequest) }}" x-show="confirmCancel" x-cloak class="space-y-3">
                @csrf
                <p class="text-sm font-semibold text-danger">{{ __('booking.status.cancel_confirm') }}</p>
                <div class="flex flex-wrap gap-2.5">
                    <button type="submit"
                            class="min-h-[44px] px-4 py-2 rounded-lg bg-danger text-white font-semibold text-sm">
                        {{ __('booking.status.cancel_btn') }}
                    </button>
                    <button type="button" @click="confirmCancel = false"
                            class="min-h-[44px] px-4 py-2 rounded-lg border border-border-subtle text-ink font-semibold text-sm">
                        {{ __('booking.confirmation.home_btn') }}
                    </button>
                </div>
            </form>
        </div>
    @elseif ($pastCutoff)
        <p class="text-sm text-warning-text bg-warning-bg border border-warning-text/30 rounded-xl p-4">
            {{ __('booking.status.cancel_cutoff_note') }}
        </p>
    @endif
</div>
@endsection
