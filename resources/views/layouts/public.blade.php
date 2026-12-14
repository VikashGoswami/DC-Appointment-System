@php
    $locale = app()->getLocale();
    $settings = \App\Models\SiteSetting::allCached();
    $switchTo = $locale === 'hi' ? 'en' : 'hi';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', __('booking.app_title'))</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col bg-cream text-ink font-sans antialiased">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:bg-white focus:text-navy focus:px-4 focus:py-2 focus:rounded-lg focus:border-2 focus:border-navy">
        {{ __('booking.nav.skip_to_content') }}
    </a>

    <header class="bg-navy text-white border-b border-navy-dark">
        <div class="max-w-6xl mx-auto px-4 py-3 grid grid-cols-1 md:grid-cols-[1fr_auto_1fr] items-center gap-3">
            <div class="hidden md:block" aria-hidden="true"></div>

            <a href="{{ route('landing') }}"
               class="inline-flex items-center justify-center gap-2.5 sm:gap-3.5 min-h-[44px] text-white hover:opacity-95 focus-visible:outline-white mx-auto">
                <img src="{{ asset('images/emblem-india.svg') }}"
                     alt="{{ __('booking.nav.india_emblem_alt') }}"
                     class="h-10 sm:h-12 w-auto object-contain shrink-0">

                <span class="text-center">
                    <span class="block text-sm sm:text-lg font-bold leading-tight">{{ __('booking.office_name_hi') }}</span>
                    <span class="block text-[11px] sm:text-xs text-white/85 leading-tight mt-0.5">{{ __('booking.office_name_en') }}</span>
                </span>

                <img src="{{ asset('images/emblem-jharkhand.png') }}"
                     alt="{{ __('booking.nav.jharkhand_emblem_alt') }}"
                     class="w-10 h-10 sm:w-12 sm:h-12 rounded-full bg-white p-0.5 object-contain shrink-0">
            </a>

            <nav aria-label="Primary" class="flex items-center justify-center md:justify-end gap-2 sm:gap-3">
                <a href="{{ route('status.index') }}"
                   class="inline-flex items-center min-h-[44px] px-3 py-2 rounded-lg text-sm font-medium text-white hover:bg-navy-dark transition-colors">
                    {{ __('booking.nav.status') }}
                </a>
                <a href="{{ route('lang.switch', $switchTo) }}"
                   aria-label="{{ __('booking.nav.lang_switch_aria') }}"
                   class="inline-flex items-center min-h-[44px] px-3.5 py-2 rounded-lg text-sm font-semibold bg-white/10 hover:bg-navy-dark border border-white/25 text-white transition-colors">
                    {{ __('booking.nav.lang_label') }}
                </a>
            </nav>
        </div>
    </header>

    <main id="main-content" class="flex-1">
        @yield('content')
        {{ $slot ?? '' }}
    </main>

    <footer class="bg-white border-t border-border-subtle {{ request()->routeIs('book.create') ? 'mt-4 lg:mt-2' : 'mt-12' }}">
        <div class="max-w-6xl mx-auto px-4 {{ request()->routeIs('book.create') ? 'py-3 flex flex-wrap items-center justify-between gap-2 text-xs text-muted' : 'py-8 grid grid-cols-1 sm:grid-cols-2 gap-6 text-sm text-muted' }}">
            @if (request()->routeIs('book.create'))
                <p class="font-semibold text-ink">{{ __('booking.office_name_hi') }} — {{ __('booking.office_name_en') }}</p>
                <p>
                    @if (!empty($settings['office_email']))
                        <a href="mailto:{{ $settings['office_email'] }}" class="text-navy underline">{{ $settings['office_email'] }}</a>
                    @endif
                    @if (!empty($settings['office_phone']))
                        &middot; {{ $settings['office_phone'] }}
                    @endif
                </p>
            @else
                <div>
                    <p class="font-bold text-ink text-base">{{ __('booking.office_name_hi') }}</p>
                    <p class="text-xs mt-0.5">{{ __('booking.office_name_en') }}</p>
                    <p class="mt-2">
                        {{ $locale === 'hi' ? ($settings['office_address_hi'] ?? $settings['office_address'] ?? '') : ($settings['office_address'] ?? '') }}
                    </p>
                    <p class="mt-2 text-xs">{{ __('booking.landing.privacy_note') }}</p>
                </div>
                <div class="sm:text-right space-y-1.5">
                    <p class="font-semibold text-ink">{{ __('booking.landing.contact_heading') }}</p>
                    @if (!empty($settings['office_email']))
                        <p>
                            <a href="mailto:{{ $settings['office_email'] }}" class="text-navy underline hover:text-navy-dark">
                                {{ $settings['office_email'] }}
                            </a>
                        </p>
                    @endif
                    @if (!empty($settings['office_phone']))
                        <p>{{ $settings['office_phone'] }}</p>
                    @endif
                    @if (!empty($settings['official_website']))
                        <p>
                            <a href="{{ $settings['official_website'] }}" target="_blank" rel="noopener noreferrer" class="text-navy underline hover:text-navy-dark">
                                {{ __('booking.landing.official_portal') }}
                            </a>
                        </p>
                    @endif
                </div>
            @endif
        </div>
    </footer>

    @livewireScripts
</body>
</html>
