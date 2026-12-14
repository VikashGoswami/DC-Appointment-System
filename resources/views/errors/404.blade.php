@extends('layouts.public')

@section('title', '404 — '.__('booking.errors.404_title'))

@section('content')
<div class="max-w-[520px] mx-auto px-4 py-16 text-center space-y-4">
    <p class="text-sm font-bold text-navy">404</p>
    <h1 class="text-2xl font-bold text-ink">{{ __('booking.errors.404_title') }}</h1>
    <p class="text-sm text-muted">{{ __('booking.errors.404_desc') }}</p>
    <div class="pt-2">
        <a href="{{ route('landing') }}" class="inline-flex items-center justify-center min-h-[44px] px-6 py-2.5 rounded-lg bg-navy text-white font-semibold text-sm">
            {{ __('booking.confirmation.home_btn') }}
        </a>
    </div>
</div>
@endsection
