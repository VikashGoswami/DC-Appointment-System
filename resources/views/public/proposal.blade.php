@extends('layouts.public')

@section('title', __('booking.proposal.title').' — '.$proposal->appointmentRequest->ref_no)

@section('content')
@php
    $locale = app()->getLocale();
    $req = $proposal->appointmentRequest;
    $respondUrl = \Illuminate\Support\Facades\URL::temporarySignedRoute('proposal.respond', $proposal->expires_at, ['token' => $proposal->token]);
@endphp

<div class="max-w-[560px] mx-auto px-4 py-8 space-y-6">
    <div>
        <p class="text-xs font-semibold uppercase tracking-wide text-muted">{{ $req->ref_no }}</p>
        <h1 class="text-[26px] font-bold text-navy mt-1">{{ __('booking.proposal.title') }}</h1>
        <p class="mt-1 text-sm text-muted">{{ __('booking.proposal.subtitle') }}</p>
    </div>

    @if (session('proposal_result'))
        <div role="status" class="bg-[#ECF7F1] border border-success text-success rounded-xl p-4 text-sm font-semibold">
            {{ session('proposal_result') }}
        </div>
    @endif

    @if ($errors->any())
        <div role="alert" class="bg-[#FDF2F2] border border-danger text-danger rounded-xl p-4 text-sm">
            {{ $errors->first() }}
        </div>
    @endif

    <div class="bg-white border border-border-subtle rounded-xl p-6 space-y-4">
        <div class="bg-selected-tint rounded-lg p-4 border border-navy/20">
            <p class="text-xs font-semibold text-muted">{{ __('booking.proposal.suggested_slot') }}</p>
            <p class="mt-1 text-lg font-bold text-navy">
                {{ \App\Support\DateHelper::formatDate($proposal->slot_date, $locale) }}
            </p>
            <p class="text-base font-semibold text-ink">
                {{ \App\Support\DateHelper::formatSlotRange($proposal->start_time, $proposal->end_time) }}
                &middot; {{ $proposal->meeting_type->label($locale) }}
            </p>
        </div>

        @if ($proposal->reason)
            <div>
                <p class="text-xs font-semibold text-muted">{{ __('booking.proposal.reason_label') }}</p>
                <p class="mt-1 text-sm text-ink">{{ $proposal->reason }}</p>
            </div>
        @endif

        @if ($proposal->isPending())
            <div class="pt-2 space-y-4">
                <form method="POST" action="{{ $respondUrl }}">
                    @csrf
                    <input type="hidden" name="decision" value="accept">
                    <button type="submit"
                            class="w-full min-h-[48px] px-6 py-3 rounded-lg bg-saffron hover:bg-saffron-dark text-ink font-bold text-base">
                        {{ __('booking.proposal.accept_btn') }}
                    </button>
                </form>

                <form method="POST" action="{{ $respondUrl }}" class="pt-3 border-t border-border-subtle space-y-3">
                    @csrf
                    <input type="hidden" name="decision" value="decline">
                    <div>
                        <label for="decline_note" class="block text-xs font-semibold text-muted mb-1">
                            {{ __('booking.proposal.decline_note_label') }}
                        </label>
                        <input type="text" id="decline_note" name="decline_note" maxlength="300"
                               class="w-full min-h-[44px] px-3 rounded-lg border border-border-subtle bg-white text-ink">
                    </div>
                    <button type="submit"
                            class="w-full min-h-[44px] px-5 py-2.5 rounded-lg border border-danger text-danger hover:bg-[#FDF2F2] font-semibold text-sm">
                        {{ __('booking.proposal.decline_btn') }}
                    </button>
                </form>
            </div>
        @elseif ($proposal->expires_at->isPast() && $proposal->response === \App\Enums\ProposalResponse::Pending)
            <p class="text-sm text-warning-text bg-warning-bg rounded-lg p-3.5">{{ __('booking.proposal.expired') }}</p>
        @else
            <p class="text-sm text-muted bg-cream rounded-lg p-3.5">
                {{ $proposal->response->label($locale) }}
            </p>
        @endif
    </div>
</div>
@endsection
