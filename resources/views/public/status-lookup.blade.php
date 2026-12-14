@extends('layouts.public')

@section('title', __('booking.status.lookup_title').' — '.__('booking.office_name_hi'))

@section('content')
<div class="max-w-[540px] mx-auto px-4 py-8 space-y-6">
    <div>
        <h1 class="text-[26px] sm:text-[32px] font-bold text-navy leading-tight">
            {{ __('booking.status.lookup_title') }}
        </h1>
        <p class="mt-1.5 text-sm text-muted">
            {{ __('booking.status.lookup_subtitle') }}
        </p>
    </div>

    @if ($errors->has('lookup'))
        <div role="alert" class="bg-[#FDF2F2] border border-danger rounded-xl p-4 text-sm text-danger">
            {{ $errors->first('lookup') }}
        </div>
    @endif

    <livewire:public.status-lookup />

    <div class="bg-white border border-border-subtle rounded-xl p-5 space-y-3">
        <h2 class="text-sm font-bold text-navy">{{ __('booking.status.forgot_ref_title') }}</h2>

        @if (session('resend_message'))
            <p role="status" class="text-sm bg-[#ECF7F1] border border-success text-success rounded-lg p-3">
                {{ session('resend_message') }}
            </p>
        @endif

        <form method="POST" action="{{ route('status.resend-refs') }}" class="flex flex-col sm:flex-row gap-2.5">
            @csrf
            <label for="resend_email" class="sr-only">{{ __('booking.status.email_label') }}</label>
            <input type="email" id="resend_email" name="email" required
                   placeholder="{{ __('booking.otp.email_placeholder') }}"
                   class="flex-1 min-h-[44px] px-3.5 rounded-lg border border-border-subtle bg-white text-ink">
            <button type="submit"
                    class="min-h-[44px] px-4 rounded-lg bg-white border border-navy text-navy hover:bg-selected-tint font-semibold text-sm shrink-0">
                {{ __('booking.status.forgot_ref_btn') }}
            </button>
        </form>
    </div>
</div>
@endsection
