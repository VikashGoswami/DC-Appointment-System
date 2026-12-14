<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Meet\GoogleCalendarMeetProvider;
use Carbon\CarbonImmutable;
use Filament\Notifications\Notification;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class GoogleMeetingController extends Controller
{
    public function connect(Request $request, GoogleCalendarMeetProvider $provider): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user !== null && $user->is_active && $user->isSuperAdmin(), 403);

        if (! $provider->isConfigured()) {
            Notification::make()
                ->danger()
                ->title('Google OAuth credentials are not configured in .env')
                ->send();

            return redirect('/admin/site-settings');
        }

        $state = Str::random(40);
        $request->session()->put('google_oauth_state', $state);

        $client = $provider->buildClient();
        $client->setState($state);

        return redirect()->away($client->createAuthUrl());
    }

    public function callback(Request $request, GoogleCalendarMeetProvider $provider): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user !== null && $user->is_active && $user->isSuperAdmin(), 403);

        $expectedState = (string) $request->session()->pull('google_oauth_state', '');
        if ($expectedState === '' || ! hash_equals($expectedState, (string) $request->query('state', ''))) {
            Notification::make()
                ->danger()
                ->title('Invalid Google OAuth state. Please try connecting again.')
                ->send();

            return redirect('/admin/site-settings');
        }

        if ($request->filled('error') || ! $request->filled('code')) {
            Notification::make()
                ->danger()
                ->title('Google authorization failed: '.(string) $request->query('error', 'missing code'))
                ->send();

            return redirect('/admin/site-settings');
        }

        $client = $provider->buildClient();
        $token = $client->fetchAccessTokenWithAuthCode((string) $request->query('code'));

        if (isset($token['error']) || empty($token['access_token'])) {
            Notification::make()
                ->danger()
                ->title('Google token exchange failed: '.(string) ($token['error_description'] ?? $token['error'] ?? 'unknown error'))
                ->send();

            return redirect('/admin/site-settings');
        }

        $user->update([
            'google_access_token' => $token['access_token'],
            'google_refresh_token' => $token['refresh_token'] ?? $user->google_refresh_token,
            'google_token_expires_at' => now()->addSeconds((int) ($token['expires_in'] ?? 3500)),
            'google_connected_email' => $user->email,
        ]);

        Notification::make()
            ->success()
            ->title('Google Calendar connected successfully')
            ->send();

        return redirect('/admin/site-settings');
    }

    public function disconnect(Request $request): RedirectResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user !== null && $user->is_active && $user->isSuperAdmin(), 403);

        $user->update([
            'google_access_token' => null,
            'google_refresh_token' => null,
            'google_token_expires_at' => null,
            'google_connected_email' => null,
        ]);

        Notification::make()
            ->success()
            ->title('Google Calendar disconnected')
            ->send();

        return redirect('/admin/site-settings');
    }

    public function scheduleMeeting(Request $request, GoogleCalendarMeetProvider $provider): JsonResponse
    {
        /** @var User|null $user */
        $user = $request->user();
        abort_unless($user !== null && $user->is_active, 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'start_time' => ['required', 'string'],
            'end_time' => ['required', 'string'],
            'emails' => ['required', 'array', 'min:1'],
            'emails.*' => ['required', 'email'],
        ]);

        $connected = $provider->connectedUser($user);
        if ($connected === null) {
            return response()->json(['message' => 'Google Calendar is not connected.'], 422);
        }

        $client = $provider->authorizedClientFor($connected);
        if ($client === null) {
            return response()->json(['message' => 'Google OAuth token expired. Please reconnect Google Calendar.'], 422);
        }

        $start = CarbonImmutable::parse($validated['date'].' '.$validated['start_time'], 'Asia/Kolkata');
        $end = CarbonImmutable::parse($validated['date'].' '.$validated['end_time'], 'Asia/Kolkata');
        if ($end->lte($start)) {
            return response()->json(['message' => 'end_time must be after start_time.'], 422);
        }

        $calendar = new Calendar($client);
        $attendees = array_map(static fn (string $email): array => ['email' => $email], $validated['emails']);

        $event = new Event([
            'summary' => $validated['title'],
            'description' => 'Meeting scheduled through DC Dhanbad Appointment System.',
            'start' => [
                'dateTime' => $start->toRfc3339String(),
                'timeZone' => 'Asia/Kolkata',
            ],
            'end' => [
                'dateTime' => $end->toRfc3339String(),
                'timeZone' => 'Asia/Kolkata',
            ],
            'attendees' => $attendees,
            'conferenceData' => [
                'createRequest' => [
                    'requestId' => (string) Str::uuid(),
                    'conferenceSolutionKey' => [
                        'type' => 'hangoutsMeet',
                    ],
                ],
            ],
        ]);

        $createdEvent = $calendar->events->insert(
            'primary',
            $event,
            [
                'conferenceDataVersion' => 1,
                'sendUpdates' => 'all',
            ],
        );

        $meetLink = $createdEvent->getHangoutLink();
        if (empty($meetLink)) {
            foreach ($createdEvent->getConferenceData()?->getEntryPoints() ?? [] as $entry) {
                if ($entry->getEntryPointType() === 'video' && ! empty($entry->getUri())) {
                    $meetLink = $entry->getUri();
                    break;
                }
            }
        }

        return response()->json([
            'success' => true,
            'event_id' => $createdEvent->getId(),
            'calendar_link' => $createdEvent->getHtmlLink(),
            'meet_link' => $meetLink,
            'conference_status' => $createdEvent->getConferenceData()?->getCreateRequest()?->getStatus()?->getStatusCode(),
        ]);
    }
}
