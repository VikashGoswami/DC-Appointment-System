<x-filament-panels::page>
    <style>
        .dc-cal-toolbar {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 0.75rem;
            margin-bottom: 1.25rem;
        }
        .dc-cal-group {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            gap: 0.5rem;
        }
        .dc-cal-date-input {
            border: 1px solid #d4d4d8;
            border-radius: 0.5rem;
            padding: 0.4rem 0.65rem;
            font-size: 0.875rem;
            background: #ffffff;
            color: #09090b;
        }
        .dark .dc-cal-date-input {
            background: #18181b;
            border-color: #3f3f46;
            color: #fafafa;
        }
        .dc-cal-grid {
            display: grid;
            grid-template-columns: 1fr;
            gap: 1rem;
        }
        .dc-cal-grid-week {
            grid-template-columns: 1fr;
        }
        @media (min-width: 768px) {
            .dc-cal-grid-week {
                grid-template-columns: repeat(2, minmax(0, 1fr));
            }
        }
        @media (min-width: 1280px) {
            .dc-cal-grid-week {
                grid-template-columns: repeat(4, minmax(0, 1fr));
            }
        }
        .dc-cal-card {
            display: block;
            padding: 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid #e4e4e7;
            background: #fafafa;
            text-decoration: none;
            color: inherit;
        }
        .dc-cal-card:hover {
            background: #f1f5f9;
        }
        .dark .dc-cal-card {
            background: rgba(39, 39, 42, 0.4);
            border-color: #3f3f46;
        }
    </style>

    <div>
        <div class="dc-cal-toolbar">
            <div class="dc-cal-group">
                <x-filament::button wire:click="previousPeriod" color="gray" size="sm">Previous</x-filament::button>
                <x-filament::button wire:click="goToday" color="gray" size="sm">Today</x-filament::button>
                <x-filament::button wire:click="nextPeriod" color="gray" size="sm">Next</x-filament::button>
                <input type="date" wire:model.live="currentDate" class="dc-cal-date-input">
            </div>

            <div class="dc-cal-group">
                <x-filament::button wire:click="$set('viewMode', 'day')" :color="$viewMode === 'day' ? 'primary' : 'gray'" size="sm">
                    Day View
                </x-filament::button>
                <x-filament::button wire:click="$set('viewMode', 'week')" :color="$viewMode === 'week' ? 'primary' : 'gray'" size="sm">
                    Week View
                </x-filament::button>
            </div>
        </div>

        <div class="dc-cal-grid {{ $viewMode === 'week' ? 'dc-cal-grid-week' : '' }}">
            @foreach ($this->days as $day)
                <x-filament::section :heading="$day['label']">
                    <div style="font-size: 0.75rem; color: #71717a; margin-bottom: 0.75rem; display: flex; gap: 0.875rem;">
                        <span>Free In-Person: <strong>{{ $day['free_in_person'] }}</strong></span>
                        <span>Free Video: <strong>{{ $day['free_video'] }}</strong></span>
                    </div>

                    @if ($day['appointments']->isEmpty())
                        <p style="font-size: 0.875rem; color: #71717a; margin: 0;">No appointments scheduled.</p>
                    @else
                        <div style="display: flex; flex-direction: column; gap: 0.625rem;">
                            @foreach ($day['appointments'] as $appt)
                                @php
                                    $req = $appt->appointmentRequest;
                                @endphp
                                <a href="{{ \App\Filament\Resources\AppointmentRequests\AppointmentRequestResource::getUrl('view', ['record' => $req]) }}"
                                   class="dc-cal-card">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 0.5rem; font-size: 0.75rem; font-weight: 700;">
                                        <span>{{ \App\Support\DateHelper::formatSlotRange($appt->start_time, $appt->end_time) }}</span>
                                        <x-filament::badge :color="$appt->meeting_type->badgeColor()" size="sm">
                                            {{ $appt->meeting_type === \App\Enums\MeetingType::InPerson ? 'In-Person' : 'Video' }}
                                        </x-filament::badge>
                                    </div>
                                    <div style="margin-top: 0.3rem; font-size: 0.875rem; font-weight: 600;">{{ $req->name }}</div>
                                    <div style="font-size: 0.75rem; color: #71717a;">
                                        {{ $req->ref_no }} &middot; {{ $req->status->label('en') }}
                                        @if ($appt->is_override)
                                            &middot; <span style="color: #b45309; font-weight: 600;">Override</span>
                                        @endif
                                    </div>
                                </a>
                            @endforeach
                        </div>
                    @endif
                </x-filament::section>
            @endforeach
        </div>
    </div>
</x-filament-panels::page>
