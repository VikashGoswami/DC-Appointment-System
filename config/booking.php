<?php

return [
    'min_lead_hours' => (int) env('BOOKING_MIN_LEAD_HOURS', 24),
    'min_lead_days' => (int) env('BOOKING_MIN_LEAD_DAYS', 2),
    'max_advance_days' => (int) env('BOOKING_MAX_ADVANCE_DAYS', 30),
    'max_active_per_email' => (int) env('BOOKING_MAX_ACTIVE_PER_EMAIL', 2),
    'cancel_cutoff_hours' => (int) env('BOOKING_CANCEL_CUTOFF_HOURS', 2),
    'min_fill_seconds' => (int) env('BOOKING_MIN_FILL_SECONDS', 3),
    'video_join_minutes_before' => (int) env('VIDEO_JOIN_MINUTES_BEFORE', 10),
    'proposal_ttl_hours' => (int) env('PROPOSAL_TTL_HOURS', 48),

    'otp' => [
        'ttl_minutes' => (int) env('OTP_TTL_MINUTES', 5),
        'max_attempts' => (int) env('OTP_MAX_ATTEMPTS', 3),
        'resend_cooldown_seconds' => (int) env('OTP_RESEND_COOLDOWN_SECONDS', 60),
        'token_ttl_minutes' => (int) env('OTP_TOKEN_TTL_MINUTES', 10),
        'log_fallback' => (bool) env('OTP_LOG_FALLBACK', false),
    ],

    'upload' => [
        'disk' => 'private',
        'max_kb' => (int) env('UPLOAD_MAX_KB', 5120),
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png'],
    ],

    'meet_provider' => env('MEET_PROVIDER', 'manual'),

    'admin' => [
        'email' => env('ADMIN_EMAIL', 'admin@dhanbad.gov.in'),
        'password' => env('ADMIN_PASSWORD', 'ChangeMe@2026'),
    ],
];
