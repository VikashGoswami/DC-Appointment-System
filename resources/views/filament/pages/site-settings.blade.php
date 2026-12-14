@php
    $googleProvider = app(\App\Services\Meet\GoogleCalendarMeetProvider::class);
    $googleConfigured = $googleProvider->isConfigured();
    $connectedUser = $googleProvider->connectedUser();
@endphp

<x-filament-panels::page>
    <div style="display: flex; flex-direction: column; gap: 1.5rem;">
        <x-filament::section heading="Google Meet & Calendar API Integration" icon="heroicon-o-video-camera">
            <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 1rem;">
                <div style="font-size: 0.875rem;">
                    @if (! $googleConfigured)
                        <p style="margin: 0; color: #b91c1c; font-weight: 600;">
                            Google OAuth credentials (GOOGLE_CLIENT_ID / GOOGLE_CLIENT_SECRET / GOOGLE_REDIRECT_URI) are missing in .env.
                        </p>
                    @elseif ($connectedUser !== null)
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <x-filament::badge color="success" icon="heroicon-o-check-circle">
                                Connected
                            </x-filament::badge>
                            <span>
                                Office Google Calendar connected via <strong>{{ $connectedUser->google_connected_email ?? $connectedUser->email }}</strong>.
                                Video appointments will automatically generate Google Meet links.
                            </span>
                        </div>
                    @else
                        <div style="display: flex; align-items: center; gap: 0.5rem;">
                            <x-filament::badge color="warning">
                                Not Connected
                            </x-filament::badge>
                            <span>Connect the DC office Google account to automatically generate Google Meet links when approving video appointments.</span>
                        </div>
                    @endif
                </div>

                @if ($googleConfigured)
                    <div style="display: flex; align-items: center; gap: 0.5rem;">
                        <x-filament::button
                            tag="a"
                            size="sm"
                            color="primary"
                            icon="heroicon-o-link"
                            href="{{ route('google.connect') }}">
                            {{ $connectedUser !== null ? 'Reconnect Google Calendar' : 'Connect Google Calendar' }}
                        </x-filament::button>

                        @if ($connectedUser !== null)
                            <form method="POST" action="{{ route('google.disconnect') }}">
                                @csrf
                                <x-filament::button type="submit" size="sm" color="danger">
                                    Disconnect
                                </x-filament::button>
                            </form>
                        @endif
                    </div>
                @endif
            </div>
        </x-filament::section>

        <form wire:submit="save" style="display: flex; flex-direction: column; gap: 1.5rem;">
            {{ $this->form }}

            <div>
                <x-filament::button type="submit">
                    Save Settings
                </x-filament::button>
            </div>
        </form>
    </div>
</x-filament-panels::page>
