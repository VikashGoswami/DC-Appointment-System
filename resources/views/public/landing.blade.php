@extends('layouts.public')

@section('content')
@php
    $locale = app()->getLocale();
    $dcName = $locale === 'hi'
        ? ($settings['dc_name_hi'] ?? $settings['dc_name'] ?? 'उपायुक्त, धनबाद')
        : ($settings['dc_name'] ?? 'Deputy Commissioner, Dhanbad');
    $dcDesignation = $locale === 'hi'
        ? ($settings['dc_designation_hi'] ?? $settings['dc_designation'] ?? 'उपायुक्त एवं जिला दण्डाधिकारी, धनबाद')
        : ($settings['dc_designation'] ?? 'Deputy Commissioner & District Magistrate, Dhanbad');
    $intro = $locale === 'hi'
        ? ($settings['intro_hi'] ?? '')
        : ($settings['intro_en'] ?? '');
    $photo = $settings['dc_photo'] ?? null;
@endphp

<section class="max-w-5xl mx-auto px-4 pt-8 pb-10 sm:pt-12 sm:pb-14">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-8 items-center">
        {{-- Photo card: first on mobile, right column on desktop --}}
        <div class="order-1 lg:order-2 lg:col-span-5">
            <div class="bg-white border border-border-subtle rounded-xl p-5 shadow-xs max-w-sm mx-auto">
                <div class="aspect-[4/3] w-full rounded-lg overflow-hidden bg-selected-tint flex items-center justify-center border border-border-subtle">
                    @if (!empty($photo))
                        <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($photo) }}"
                             alt="{{ $dcName }}"
                             class="w-full h-full object-cover object-top">
                    @else
                        <div class="text-center px-4 py-6">
                            <svg class="w-16 h-16 mx-auto text-navy/60" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 6a3.75 3.75 0 1 1-7.5 0 3.75 3.75 0 0 1 7.5 0ZM4.501 20.118a7.5 7.5 0 0 1 14.998 0A17.933 17.933 0 0 1 12 21.75c-2.676 0-5.216-.584-7.499-1.632Z" />
                            </svg>
                            <p class="mt-2 text-xs font-medium text-muted">{{ __('booking.office_name_hi') }}</p>
                        </div>
                    @endif
                </div>
                <div class="mt-4 text-center">
                    <p class="text-lg font-bold text-navy">{{ $dcName }}</p>
                    <p class="text-sm text-muted mt-0.5">{{ $dcDesignation }}</p>
                </div>
            </div>
        </div>

        {{-- Hero copy: second on mobile, left column on desktop --}}
        <div class="order-2 lg:order-1 lg:col-span-7">
            <p class="inline-flex items-center gap-2 text-xs font-bold tracking-wide uppercase text-navy bg-selected-tint px-3 py-1.5 rounded-lg">
                <svg class="w-4 h-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2Z" />
                </svg>
                <span>{{ __('booking.landing.eyebrow') }}</span>
            </p>

            <h1 class="mt-4 text-[28px] sm:text-[42px] font-bold text-navy leading-tight">
                {{ __('booking.landing.h1') }}
            </h1>

            <p class="mt-4 text-base sm:text-lg text-ink max-w-2xl">
                {{ $intro }}
            </p>

            <div class="mt-7 flex flex-col sm:flex-row gap-3.5">
                <a href="{{ route('book.create') }}"
                   class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-lg bg-saffron hover:bg-saffron-dark text-ink font-bold text-base transition-colors w-full sm:w-auto">
                    <span>{{ __('booking.landing.book_cta') }}</span>
                    <svg class="w-5 h-5 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 4.5 21 12m0 0-7.5 7.5M21 12H3" />
                    </svg>
                </a>

                <a href="{{ route('status.index') }}"
                   class="inline-flex items-center justify-center gap-2 min-h-[48px] px-6 py-3 rounded-lg bg-white hover:bg-selected-tint border-2 border-navy text-navy font-semibold text-base transition-colors w-full sm:w-auto">
                    <span>{{ __('booking.landing.status_cta') }}</span>
                </a>
            </div>
        </div>
    </div>
</section>

<section class="max-w-5xl mx-auto px-4 pb-6">
    <h2 class="text-[22px] sm:text-[26px] font-bold text-navy mb-5">
        {{ __('booking.landing.steps_heading') }}
    </h2>
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        @foreach ([1, 2, 3] as $step)
            <div class="bg-white border border-border-subtle rounded-xl p-5">
                <div class="w-9 h-9 rounded-lg bg-selected-tint text-navy font-bold flex items-center justify-center text-base">
                    {{ $step }}
                </div>
                <h3 class="mt-3 text-lg font-bold text-ink">
                    {{ __("booking.landing.step{$step}_title") }}
                </h3>
                <p class="mt-1.5 text-sm text-muted">
                    {{ __("booking.landing.step{$step}_desc") }}
                </p>
            </div>
        @endforeach
    </div>
</section>
@endsection
