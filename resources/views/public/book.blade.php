@extends('layouts.public')

@section('title', __('booking.form.page_title').' — '.__('booking.office_name_hi'))

@section('content')
<div class="max-w-6xl mx-auto px-4 py-4 lg:py-3">
    <div class="flex flex-wrap items-baseline justify-between gap-2 mb-3">
        <h1 class="text-[22px] sm:text-[26px] font-bold text-navy leading-tight">
            {{ __('booking.form.page_title') }}
        </h1>
        <p class="text-xs sm:text-sm text-muted">
            {{ __('booking.form.page_subtitle') }}
        </p>
    </div>

    <livewire:public.booking-form />
</div>
@endsection
