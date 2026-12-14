@extends('layouts.public')

@section('title', __('booking.confirmation.title').' — '.$appointmentRequest->ref_no)

@section('content')
@php
    $locale = app()->getLocale();
@endphp
<div class="max-w-[640px] mx-auto px-4 py-8">
    <div class="bg-white border border-border-subtle rounded-xl p-6 sm:p-8 text-center">
        <div class="w-14 h-14 mx-auto rounded-full bg-[#ECF7F1] border border-success text-success flex items-center justify-center" aria-hidden="true">
            <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
                <path stroke-linecap="round" stroke-linejoin="round" d="m4.5 12.75 6 6 9-13.5" />
            </svg>
        </div>

        <h1 class="mt-4 text-2xl sm:text-[28px] font-bold text-navy">
            {{ __('booking.confirmation.title') }}
        </h1>
        <p class="mt-2 text-sm text-muted">
            {{ __('booking.confirmation.subtitle') }}
        </p>

        <div x-data="{ copied: false }" class="mt-6 bg-selected-tint border border-navy/25 rounded-xl p-5">
            <p class="text-xs font-semibold uppercase tracking-wide text-muted">
                {{ __('booking.confirmation.ref_label') }}
            </p>
            <p class="mt-1 text-2xl sm:text-3xl font-bold text-navy tracking-wide">
                {{ $appointmentRequest->ref_no }}
            </p>
            <button type="button"
                    @click="navigator.clipboard.writeText('{{ $appointmentRequest->ref_no }}'); copied = true; setTimeout(() => copied = false, 2000)"
                    class="mt-3 inline-flex items-center gap-1.5 min-h-[44px] px-4 py-2 rounded-lg bg-white border border-navy text-navy text-sm font-semibold hover:bg-cream transition-colors">
                <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h8a2 2 0 0 1 2 2v2m-6 12h8a2 2 0 0 0 2-2v-8a2 2 0 0 0-2-2h-8a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2Z" />
                </svg>
                <span x-text="copied ? '{{ __('booking.confirmation.copied') }}' : '{{ __('booking.confirmation.copy_button') }}'"></span>
            </button>
        </div>

        <div class="mt-6 text-left bg-cream border border-border-subtle rounded-xl p-4 space-y-2">
            <h2 class="text-sm font-bold text-navy">{{ __('booking.confirmation.next_title') }}</h2>
            <ul class="text-sm text-ink space-y-1.5 list-disc pl-5">
                <li>{{ __('booking.confirmation.next_1') }}</li>
                <li>{{ __('booking.confirmation.next_2') }}</li>
                <li>{{ __('booking.confirmation.next_3') }}</li>
            </ul>
            <div class="pt-2 border-t border-border-subtle mt-3 text-xs text-muted">
                <span class="font-semibold text-ink">{{ $appointmentRequest->meeting_type->label($locale) }}</span>
                @if ($appointmentRequest->purpose)
                    &middot; {{ $appointmentRequest->purpose->localizedName($locale) }}
                @endif
            </div>
        </div>

        <div class="mt-6 flex flex-col sm:flex-row gap-3 justify-center">
            <a href="{{ route('status.index') }}"
               class="inline-flex items-center justify-center min-h-[48px] px-6 py-3 rounded-lg bg-saffron hover:bg-saffron-dark text-ink font-bold text-base w-full sm:w-auto">
                {{ __('booking.confirmation.check_status_btn') }}
            </a>
            <a href="{{ route('landing') }}"
               class="inline-flex items-center justify-center min-h-[48px] px-6 py-3 rounded-lg bg-white hover:bg-selected-tint border border-navy text-navy font-semibold text-base w-full sm:w-auto">
                {{ __('booking.confirmation.home_btn') }}
            </a>
        </div>
    </div>
</div>
@endsection
