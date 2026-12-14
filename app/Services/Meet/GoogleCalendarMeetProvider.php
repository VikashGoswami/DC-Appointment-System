<?php

namespace App\Services\Meet;

use App\Enums\UserRole;
use App\Models\Appointment;
use App\Models\User;
use Carbon\CarbonImmutable;
use Google\Client;
use Google\Service\Calendar;
use Google\Service\Calendar\Event;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleCalendarMeetProvider implements MeetLinkProvider
{
    public function isConfigured(): bool
    {
        return ! empty(config('services.google.client_id'))
            && ! empty(config('services.google.client_secret'))
            && ! empty(config('services.google.redirect'));
    }

    public function connectedUser(?User $preferredUser = null): ?User
    {
        if ($preferredUser !== null && $preferredUser->is_active && $preferredUser->hasGoogleConnected()) {
            return $preferredUser;
        }

        $authUser = auth()->user();
        if ($authUser instanceof User && $authUser->is_active && $authUser->hasGoogleConnected()) {
            return $authUser;
        }

        return User::query()
            ->where('role', UserRole::SuperAdmin->value)
            ->where('is_active', true)
            ->where(function ($q): void {
                $q->whereNotNull('google_refresh_token')
                    ->orWhereNotNull('google_access_token');
            })
            ->orderBy('id')
            ->first();
    }

    public function isConnected(?User $preferredUser = null): bool
    {
        return $this->isConfigured() && $this->connectedUser($preferredUser) !== null;
    }

    public function buildClient(): Client
    {
        $client = new Client;
        $client->setClientId((string) config('services.google.client_id'));
        $client->setClientSecret((string) config('services.google.client_secret'));
        $client->setRedirectUri((string) config('services.google.redirect'));
        $client->setScopes([Calendar::CALENDAR_EVENTS]);
        $client->setAccessType('offline');
        $client->setPrompt('consent');
        $client->setIncludeGrantedScopes(true);

        return $client;
    }

    public function authorizedClientFor(User $user): ?Client
    {
        if (! $this->isConfigured() || ! $user->hasGoogleConnected()) {
            return null;
        }

        $client = $this->buildClient();

        $expiresIn = 0;
        $created = time();
        if ($user->google_token_expires_at !== null) {
            $secondsLeft = now()->diffInSeconds($user->google_token_expires_at, false);
            $expiresIn = max(0, (int) $secondsLeft);
        }

        if (! empty($user->google_access_token)) {
            $client->setAccessToken([
                'access_token' => $user->google_access_token,
                'refresh_token' => $user->google_refresh_token,
                'expires_in' => $expiresIn,
                'created' => $created,
            ]);
        }

        if ($client->isAccessTokenExpired()) {
            if (empty($user->google_refresh_token)) {
                return null;
            }

            $newToken = $client->fetchAccessTokenWithRefreshToken($user->google_refresh_token);
            if (isset($newToken['error']) || empty($newToken['access_token'])) {
                Log::warning('Google OAuth token refresh failed', [
                    'user_id' => $user->id,
                    'error' => $newToken['error'] ?? 'unknown',
                ]);

                return null;
            }

            $user->update([
                'google_access_token' => $newToken['access_token'],
                'google_refresh_token' => $newToken['refresh_token'] ?? $user->google_refresh_token,
                'google_token_expires_at' => now()->addSeconds((int) ($newToken['expires_in'] ?? 3500)),
            ]);
        }

        return $client;
    }

    /**
     * @return array{link: string, event_id: ?string}|null
     */
    public function createFor(Appointment $appointment): ?array
    {
        $user = $this->connectedUser($appointment->assignedByUser);
        if ($user === null) {
            return null;
        }

        try {
            $client = $this->authorizedClientFor($user);
            if ($client === null) {
                return null;
            }

            $calendar = new Calendar($client);
            $req = $appointment->appointmentRequest;

            $startDateTime = CarbonImmutable::parse(
                $appointment->slot_date->format('Y-m-d').' '.$appointment->start_time,
                'Asia/Kolkata',
            )->toRfc3339String();

            $endDateTime = CarbonImmutable::parse(
                $appointment->slot_date->format('Y-m-d').' '.$appointment->end_time,
                'Asia/Kolkata',
            )->toRfc3339String();

            $attendees = [];
            if (! empty($req->email)) {
                $attendees[] = ['email' => $req->email];
            }

            $purposeName = $req->purpose !== null ? $req->purpose->name_en : '';

            $event = new Event([
                'summary' => "DC Dhanbad Appointment: {$req->ref_no} — {$req->name}",
                'description' => "Request ID: {$req->ref_no}\nCitizen: {$req->name}\nPurpose: {$purposeName}\n\n{$req->description}",
                'start' => [
                    'dateTime' => $startDateTime,
                    'timeZone' => 'Asia/Kolkata',
                ],
                'end' => [
                    'dateTime' => $endDateTime,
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

            $link = $createdEvent->getHangoutLink();
            if (empty($link)) {
                $entryPoints = $createdEvent->getConferenceData()?->getEntryPoints() ?? [];
                foreach ($entryPoints as $entry) {
                    if ($entry->getEntryPointType() === 'video' && ! empty($entry->getUri())) {
                        $link = $entry->getUri();
                        break;
                    }
                }
            }

            if (empty($link)) {
                Log::warning('Google Calendar event created without Meet link', [
                    'event_id' => $createdEvent->getId(),
                    'ref_no' => $req->ref_no,
                ]);

                return null;
            }

            return [
                'link' => $link,
                'event_id' => $createdEvent->getId(),
            ];
        } catch (\Throwable $e) {
            Log::error('Google Calendar Meet creation failed', [
                'message' => $e->getMessage(),
            ]);

            return null;
        }
    }

    public function cancelEvent(Appointment $appointment): void
    {
        if (empty($appointment->google_event_id)) {
            return;
        }

        $user = $this->connectedUser($appointment->assignedByUser);
        if ($user === null) {
            return;
        }

        try {
            $client = $this->authorizedClientFor($user);
            if ($client === null) {
                return;
            }

            $calendar = new Calendar($client);
            $calendar->events->delete('primary', $appointment->google_event_id, [
                'sendUpdates' => 'all',
            ]);
        } catch (\Throwable $e) {
            Log::warning('Failed to delete Google Calendar event on cancellation', [
                'event_id' => $appointment->google_event_id,
                'message' => $e->getMessage(),
            ]);
        }
    }
}
