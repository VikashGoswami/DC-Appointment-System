<?php

namespace App\Providers;

use App\Services\Meet\GoogleCalendarMeetProvider;
use App\Services\Meet\ManualMeetLinkProvider;
use App\Services\Meet\MeetLinkProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(MeetLinkProvider::class, function (): MeetLinkProvider {
            return match (config('booking.meet_provider')) {
                'google' => new GoogleCalendarMeetProvider,
                default => new ManualMeetLinkProvider,
            };
        });
    }

    public function boot(): void
    {
        if (app()->environment('production')) {
            URL::forceScheme('https');
        }

        RateLimiter::for('slots', function (Request $request): Limit {
            return Limit::perMinute(60)->by($request->ip());
        });

        RateLimiter::for('otp-send', function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });

        RateLimiter::for('otp-verify', function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('booking-submit', function (Request $request): Limit {
            return Limit::perHour(5)->by($request->ip());
        });

        RateLimiter::for('status-lookup', function (Request $request): Limit {
            return Limit::perHour(10)->by($request->ip());
        });
    }
}
