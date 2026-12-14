<?php

namespace App\Filament\Resources\AppointmentRequests\Pages;

use App\Data\SlotOption;
use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Filament\Resources\AppointmentRequests\AppointmentRequestResource;
use App\Models\AppointmentRequest;
use App\Models\RequestPreference;
use App\Models\SiteSetting;
use App\Models\User;
use App\Services\AppointmentDecisionService;
use App\Services\AuditLogger;
use App\Services\BookingException;
use App\Services\Meet\GoogleCalendarMeetProvider;
use App\Services\SlotAvailabilityService;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Illuminate\Support\Collection;
use Illuminate\Support\HtmlString;

class ViewAppointmentRequest extends ViewRecord
{
    protected static string $resource = AppointmentRequestResource::class;

    protected string $view = 'filament.resources.appointment-requests.view';

    public string $adminRemarkInput = '';

    public bool $priorityToggle = false;

    public string $priorityNoteInput = '';

    public function mount(int|string $record): void
    {
        parent::mount($record);

        /** @var AppointmentRequest $req */
        $req = $this->getRecord();
        $this->adminRemarkInput = (string) ($req->admin_remark ?? '');
        $this->priorityToggle = (bool) $req->is_priority;
        $this->priorityNoteInput = (string) ($req->priority_note ?? '');
    }

    public function saveNotesAndPriority(): void
    {
        /** @var AppointmentRequest $req */
        $req = $this->getRecord();
        /** @var User|null $actor */
        $actor = auth()->user();

        $old = [
            'is_priority' => $req->is_priority,
            'priority_note' => $req->priority_note,
            'admin_remark' => $req->admin_remark,
        ];

        $req->update([
            'is_priority' => $this->priorityToggle,
            'priority_note' => $this->priorityNoteInput !== '' ? $this->priorityNoteInput : null,
            'admin_remark' => $this->adminRemarkInput !== '' ? $this->adminRemarkInput : null,
        ]);

        app(AuditLogger::class)->log(
            action: 'notes_updated',
            request: $req,
            actor: $actor,
            oldValues: $old,
            newValues: [
                'is_priority' => $req->is_priority,
                'priority_note' => $req->priority_note,
                'admin_remark' => $req->admin_remark,
            ],
        );

        Notification::make()->success()->title('Notes and priority updated')->send();
    }

    /**
     * @return Collection<int, array{preference: RequestPreference, slot: SlotOption, other_count: int}>
     */
    public function getPreferenceCardsProperty(): Collection
    {
        /** @var AppointmentRequest $req */
        $req = $this->getRecord()->loadMissing(['preferences']);
        $availability = app(SlotAvailabilityService::class);

        return $req->preferences->map(function (RequestPreference $pref) use ($req, $availability): array {
            $slotStatus = $availability->evaluateSlotStatus(
                $pref->preferred_date,
                (string) $pref->preferred_start,
                (string) $pref->preferred_end,
                $req->meeting_type,
            );

            $otherCount = RequestPreference::query()
                ->whereDate('preferred_date', $pref->preferred_date)
                ->where('preferred_start', $pref->preferred_start)
                ->where('appointment_request_id', '!=', $req->id)
                ->whereHas('appointmentRequest', fn ($q) => $q->whereIn('status', [
                    RequestStatus::Pending->value,
                    RequestStatus::RescheduleSuggested->value,
                ]))
                ->count();

            return [
                'preference' => $pref,
                'slot' => $slotStatus,
                'other_count' => $otherCount,
            ];
        });
    }

    public function editPreferenceSlotAction(): Action
    {
        /** @var AppointmentRequest $req */
        $req = $this->getRecord();
        /** @var User|null $user */
        $user = auth()->user();

        return Action::make('editPreferenceSlot')
            ->label('Edit Time Slot')
            ->size('sm')
            ->color('gray')
            ->icon('heroicon-o-clock')
            ->visible(fn (): bool => $user !== null && $user->can('editPreferenceSlot', $req))
            ->modalHeading('Assign / Edit Time Slot for Preference')
            ->form(function (array $arguments) use ($req): array {
                $prefId = (int) ($arguments['preference_id'] ?? 0);
                $pref = $req->preferences()->find($prefId);
                $dateStr = $pref?->preferred_date->format('Y-m-d') ?? '';

                $slotOptions = $dateStr !== ''
                    ? app(SlotAvailabilityService::class)
                        ->getSlots($dateStr, $req->meeting_type, false, true)
                        ->filter(fn (SlotOption $s): bool => $s->isFree())
                        ->mapWithKeys(fn (SlotOption $s): array => [$s->start.'|'.$s->end => $s->label().' (Free)'])
                        ->all()
                    : [];

                $currentKey = $pref ? $pref->preferred_start.'|'.$pref->preferred_end : null;
                $defaultKey = ($currentKey !== null && isset($slotOptions[$currentKey]))
                    ? $currentKey
                    : (array_key_first($slotOptions) ?? null);

                return [
                    Select::make('slot_time')
                        ->label('Available Free Slots on '.($pref?->preferred_date->format('d M Y') ?? 'Date'))
                        ->options($slotOptions)
                        ->default($defaultKey)
                        ->hidden(fn (callable $get): bool => (bool) $get('use_custom_time'))
                        ->required(fn (callable $get): bool => ! (bool) $get('use_custom_time')),
                    Toggle::make('use_custom_time')
                        ->label('Enter custom time manually')
                        ->default($slotOptions === [])
                        ->live(),
                    TimePicker::make('custom_start')
                        ->label('Start Time')
                        ->seconds(false)
                        ->default($pref ? substr((string) $pref->preferred_start, 0, 5) : null)
                        ->visible(fn (callable $get): bool => (bool) $get('use_custom_time'))
                        ->required(fn (callable $get): bool => (bool) $get('use_custom_time')),
                    TimePicker::make('custom_end')
                        ->label('End Time')
                        ->seconds(false)
                        ->after('custom_start')
                        ->default($pref ? substr((string) $pref->preferred_end, 0, 5) : null)
                        ->visible(fn (callable $get): bool => (bool) $get('use_custom_time'))
                        ->required(fn (callable $get): bool => (bool) $get('use_custom_time')),
                ];
            })
            ->action(function (array $data, array $arguments) use ($req, $user): void {
                $prefId = (int) ($arguments['preference_id'] ?? 0);
                $pref = $req->preferences()->findOrFail($prefId);

                if ((bool) ($data['use_custom_time'] ?? false)) {
                    $start = (string) $data['custom_start'];
                    $end = (string) $data['custom_end'];
                } else {
                    [$start, $end] = explode('|', (string) $data['slot_time']);
                }

                try {
                    app(AppointmentDecisionService::class)->updatePreferenceSlot($pref, $start, $end, $user);
                    Notification::make()->success()->title('Preference time slot updated')->send();
                } catch (BookingException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public function forwardPreferenceAction(): Action
    {
        /** @var AppointmentRequest $req */
        $req = $this->getRecord();
        /** @var User|null $user */
        $user = auth()->user();

        return Action::make('forwardPreference')
            ->label('Forward Free Slot to Super Admin')
            ->size('sm')
            ->color('info')
            ->icon('heroicon-o-paper-airplane')
            ->visible(fn (): bool => $user !== null && $user->can('recommend', $req))
            ->modalHeading('Forward Free Slot to Super Admin')
            ->form([
                Textarea::make('note')
                    ->label('Note for Super Admin (optional)')
                    ->rows(2),
            ])
            ->action(function (array $data, array $arguments) use ($req, $user): void {
                $prefId = (int) ($arguments['preference_id'] ?? 0);
                $pref = $req->preferences()->findOrFail($prefId);

                try {
                    app(AppointmentDecisionService::class)->recommendApproval(
                        request: $req,
                        slotDate: $pref->preferred_date->format('Y-m-d'),
                        startTime: (string) $pref->preferred_start,
                        endTime: (string) $pref->preferred_end,
                        actor: $user,
                        preferenceId: $pref->id,
                        note: $data['note'] ?? null,
                    );
                    Notification::make()->success()->title('Forwarded free slot to Super Admin')->send();
                } catch (BookingException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public function approvePreferenceAction(): Action
    {
        /** @var AppointmentRequest $req */
        $req = $this->getRecord();
        /** @var User|null $user */
        $user = auth()->user();

        return Action::make('approvePreference')
            ->label('Approve Preference')
            ->size('sm')
            ->color('success')
            ->icon('heroicon-o-check')
            ->visible(fn (): bool => $user !== null && $user->can('approve', $req))
            ->modalHeading('Confirm Appointment Slot')
            ->form(fn (): array => $this->buildApprovalDetailFields($req))
            ->action(function (array $data, array $arguments) use ($req, $user): void {
                $prefId = (int) ($arguments['preference_id'] ?? 0);
                $pref = $req->preferences()->findOrFail($prefId);

                try {
                    app(AppointmentDecisionService::class)->approve(
                        request: $req,
                        slotDate: $pref->preferred_date->format('Y-m-d'),
                        startTime: (string) $pref->preferred_start,
                        endTime: (string) $pref->preferred_end,
                        actor: $user,
                        preferenceId: $pref->id,
                        meetLink: $data['meeting_link'] ?? null,
                        location: $data['location'] ?? null,
                        tokenNo: $data['token_no'] ?? null,
                    );
                    Notification::make()->success()->title('Appointment approved and citizen notified')->send();
                    $this->refreshFormData(['status']);
                } catch (BookingException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public function approveRecommendedAction(): Action
    {
        /** @var AppointmentRequest $req */
        $req = $this->getRecord();
        /** @var User|null $user */
        $user = auth()->user();

        return Action::make('approveRecommended')
            ->label('Approve Recommended Slot')
            ->size('sm')
            ->color('success')
            ->icon('heroicon-o-check-circle')
            ->visible(fn (): bool => $user !== null
                && $user->can('approve', $req)
                && $req->staff_recommendation === 'approve'
                && $req->recommended_date !== null)
            ->modalHeading('Approve Staff-Recommended Slot')
            ->form(fn (): array => $this->buildApprovalDetailFields($req))
            ->action(function (array $data) use ($req, $user): void {
                $fresh = $req->fresh();
                if ($fresh === null || $fresh->recommended_date === null || $fresh->recommended_start === null || $fresh->recommended_end === null) {
                    return;
                }

                try {
                    app(AppointmentDecisionService::class)->approve(
                        request: $fresh,
                        slotDate: $fresh->recommended_date->format('Y-m-d'),
                        startTime: (string) $fresh->recommended_start,
                        endTime: (string) $fresh->recommended_end,
                        actor: $user,
                        preferenceId: $fresh->recommended_preference_id,
                        meetLink: $data['meeting_link'] ?? null,
                        location: $data['location'] ?? null,
                        tokenNo: $data['token_no'] ?? null,
                    );
                    Notification::make()->success()->title('Staff-recommended slot approved and citizen notified')->send();
                    $this->refreshFormData(['status']);
                } catch (BookingException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    public function confirmRecommendedRejectionAction(): Action
    {
        /** @var AppointmentRequest $req */
        $req = $this->getRecord();
        /** @var User|null $user */
        $user = auth()->user();

        return Action::make('confirmRecommendedRejection')
            ->label('Confirm Rejection')
            ->size('sm')
            ->color('danger')
            ->icon('heroicon-o-x-circle')
            ->visible(fn (): bool => $user !== null
                && $user->can('reject', $req)
                && $req->staff_recommendation === 'reject')
            ->modalHeading('Confirm Rejection (Staff Recommendation)')
            ->form([
                Textarea::make('reason')
                    ->label('Rejection Reason (sent to citizen)')
                    ->default((string) ($req->recommended_reason ?? ''))
                    ->required(),
            ])
            ->action(function (array $data) use ($req, $user): void {
                try {
                    app(AppointmentDecisionService::class)->reject($req, (string) $data['reason'], $user);
                    Notification::make()->success()->title('Request rejected and citizen notified')->send();
                    $this->refreshFormData(['status']);
                } catch (BookingException $e) {
                    Notification::make()->danger()->title($e->getMessage())->send();
                }
            });
    }

    protected function getHeaderActions(): array
    {
        /** @var AppointmentRequest $req */
        $req = $this->getRecord();
        /** @var User|null $user */
        $user = auth()->user();

        return [
            Action::make('forwardCustomSlot')
                ->label('Forward Free Slot')
                ->icon('heroicon-o-paper-airplane')
                ->color('info')
                ->visible(fn (): bool => $user !== null && $user->can('recommend', $req) && ! $user->can('approve', $req))
                ->form([
                    DatePicker::make('slot_date')
                        ->label('Select Date')
                        ->required()
                        ->live(),
                    Select::make('slot_time')
                        ->label('Available Free Slot')
                        ->options(function (callable $get) use ($req): array {
                            $date = $get('slot_date');
                            if (! $date) {
                                return [];
                            }

                            return app(SlotAvailabilityService::class)
                                ->getSlots((string) $date, $req->meeting_type, false, true)
                                ->filter(fn (SlotOption $s): bool => $s->isFree())
                                ->mapWithKeys(fn (SlotOption $s): array => [$s->start.'|'.$s->end => $s->label()])
                                ->all();
                        })
                        ->required(),
                    Textarea::make('note')
                        ->label('Note for Super Admin (optional)')
                        ->rows(2),
                ])
                ->action(function (array $data) use ($req, $user): void {
                    [$start, $end] = explode('|', (string) $data['slot_time']);
                    try {
                        app(AppointmentDecisionService::class)->recommendApproval(
                            request: $req,
                            slotDate: (string) $data['slot_date'],
                            startTime: $start,
                            endTime: $end,
                            actor: $user,
                            preferenceId: null,
                            note: $data['note'] ?? null,
                        );
                        Notification::make()->success()->title('Free slot forwarded to Super Admin')->send();
                    } catch (BookingException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('forwardRejection')
                ->label('Forward for Rejection')
                ->icon('heroicon-o-exclamation-triangle')
                ->color('danger')
                ->visible(fn (): bool => $user !== null && $user->can('recommend', $req) && ! $user->can('reject', $req))
                ->form([
                    Textarea::make('reason')
                        ->label('Rejection Reason (for Super Admin review)')
                        ->required(),
                ])
                ->action(function (array $data) use ($req, $user): void {
                    try {
                        app(AppointmentDecisionService::class)->recommendRejection($req, (string) $data['reason'], $user);
                        Notification::make()->success()->title('Rejection recommendation forwarded to Super Admin')->send();
                    } catch (BookingException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('approveCustom')
                ->label('Approve Other Slot')
                ->icon('heroicon-o-check-circle')
                ->color('success')
                ->visible(fn (): bool => $user !== null && $user->can('approve', $req))
                ->form(array_merge([
                    DatePicker::make('slot_date')
                        ->required()
                        ->live(),
                    Select::make('slot_time')
                        ->label('Available Slot')
                        ->options(function (callable $get) use ($req): array {
                            $date = $get('slot_date');
                            if (! $date) {
                                return [];
                            }

                            return app(SlotAvailabilityService::class)
                                ->getSlots((string) $date, $req->meeting_type, (bool) $get('is_override'), true)
                                ->filter(fn (SlotOption $s): bool => $s->isFree())
                                ->mapWithKeys(fn (SlotOption $s): array => [$s->start.'|'.$s->end => $s->label()])
                                ->all();
                        })
                        ->hidden(fn (callable $get): bool => (bool) $get('is_override'))
                        ->required(fn (callable $get): bool => ! (bool) $get('is_override')),
                    Toggle::make('is_override')
                        ->label('Override slot rules (Super Admin)')
                        ->visible(fn (): bool => $user !== null && $user->isSuperAdmin())
                        ->live(),
                    TimePicker::make('override_start')
                        ->seconds(false)
                        ->visible(fn (callable $get): bool => (bool) $get('is_override'))
                        ->required(fn (callable $get): bool => (bool) $get('is_override')),
                    TimePicker::make('override_end')
                        ->seconds(false)
                        ->after('override_start')
                        ->visible(fn (callable $get): bool => (bool) $get('is_override'))
                        ->required(fn (callable $get): bool => (bool) $get('is_override')),
                    TextInput::make('override_reason')
                        ->label('Override Reason')
                        ->visible(fn (callable $get): bool => (bool) $get('is_override'))
                        ->required(fn (callable $get): bool => (bool) $get('is_override')),
                ], $this->buildApprovalDetailFields($req)))
                ->action(function (array $data) use ($req, $user): void {
                    $isOverride = (bool) ($data['is_override'] ?? false);
                    if ($isOverride) {
                        $start = (string) $data['override_start'];
                        $end = (string) $data['override_end'];
                    } else {
                        [$start, $end] = explode('|', (string) $data['slot_time']);
                    }

                    try {
                        app(AppointmentDecisionService::class)->approve(
                            request: $req,
                            slotDate: (string) $data['slot_date'],
                            startTime: $start,
                            endTime: $end,
                            actor: $user,
                            preferenceId: null,
                            meetLink: $data['meeting_link'] ?? null,
                            location: $data['location'] ?? null,
                            tokenNo: $data['token_no'] ?? null,
                            isOverride: $isOverride,
                            overrideReason: $data['override_reason'] ?? null,
                        );
                        Notification::make()->success()->title('Appointment approved')->send();
                    } catch (BookingException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('suggestAlternative')
                ->label('Suggest Alternative')
                ->icon('heroicon-o-calendar-days')
                ->color('warning')
                ->visible(fn (): bool => $user !== null && $user->can('suggest', $req))
                ->form([
                    DatePicker::make('slot_date')
                        ->required()
                        ->live(),
                    Select::make('slot_time')
                        ->label('Free Slot')
                        ->options(function (callable $get) use ($req): array {
                            $date = $get('slot_date');
                            if (! $date) {
                                return [];
                            }

                            return app(SlotAvailabilityService::class)
                                ->getSlots((string) $date, $req->meeting_type, false, true)
                                ->filter(fn (SlotOption $s): bool => $s->isFree())
                                ->mapWithKeys(fn (SlotOption $s): array => [$s->start.'|'.$s->end => $s->label()])
                                ->all();
                        })
                        ->required(),
                    Textarea::make('reason')
                        ->label('Reason for suggesting alternative')
                        ->required(),
                ])
                ->action(function (array $data) use ($req, $user): void {
                    [$start, $end] = explode('|', (string) $data['slot_time']);
                    try {
                        app(AppointmentDecisionService::class)->suggest(
                            request: $req,
                            slotDate: (string) $data['slot_date'],
                            startTime: $start,
                            endTime: $end,
                            reason: (string) $data['reason'],
                            actor: $user,
                        );
                        Notification::make()->success()->title('Alternative slot sent to citizen')->send();
                    } catch (BookingException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('reject')
                ->label('Reject')
                ->icon('heroicon-o-x-circle')
                ->color('danger')
                ->visible(fn (): bool => $user !== null && $user->can('reject', $req))
                ->form([
                    Textarea::make('reason')
                        ->label('Rejection Reason (sent to citizen)')
                        ->required(),
                ])
                ->action(function (array $data) use ($req, $user): void {
                    try {
                        app(AppointmentDecisionService::class)->reject($req, (string) $data['reason'], $user);
                        Notification::make()->success()->title('Request rejected')->send();
                    } catch (BookingException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('markCompleted')
                ->label('Mark Completed')
                ->icon('heroicon-o-check-badge')
                ->color('success')
                ->requiresConfirmation()
                ->visible(fn (): bool => $user !== null && $user->can('complete', $req))
                ->action(function () use ($req, $user): void {
                    try {
                        app(AppointmentDecisionService::class)->complete($req, $user);
                        Notification::make()->success()->title('Marked as completed')->send();
                    } catch (BookingException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('markNoShow')
                ->label('Mark No-Show')
                ->icon('heroicon-o-user-minus')
                ->color('danger')
                ->requiresConfirmation()
                ->visible(fn (): bool => $user !== null && $user->can('markNoShow', $req))
                ->action(function () use ($req, $user): void {
                    try {
                        app(AppointmentDecisionService::class)->markNoShow($req, $user);
                        Notification::make()->success()->title('Marked as no-show')->send();
                    } catch (BookingException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('cancelRequest')
                ->label('Cancel')
                ->icon('heroicon-o-trash')
                ->color('gray')
                ->visible(fn (): bool => $user !== null && $user->can('cancel', $req))
                ->form([
                    Textarea::make('reason')->label('Cancellation Reason'),
                ])
                ->action(function (array $data) use ($req, $user): void {
                    try {
                        app(AppointmentDecisionService::class)->cancel($req, 'admin', $user, $data['reason'] ?? null);
                        Notification::make()->success()->title('Appointment cancelled and slot released')->send();
                    } catch (BookingException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
        ];
    }

    /**
     * @return array<int, Placeholder|TextInput>
     */
    private function buildApprovalDetailFields(AppointmentRequest $req): array
    {
        if ($req->meeting_type === MeetingType::Video) {
            if (config('booking.meet_provider') === 'google') {
                $isConnected = app(GoogleCalendarMeetProvider::class)->isConnected();

                if ($isConnected) {
                    return [
                        Placeholder::make('auto_meet_ready')
                            ->label('Google Meet Link')
                            ->content('A Google Meet link will be automatically generated via your connected Google Calendar and emailed to the citizen.'),
                    ];
                }

                return [
                    Placeholder::make('auto_meet_connect_required')
                        ->label('Google Calendar Not Connected')
                        ->content(new HtmlString(
                            'Please <a href="'.e(route('google.connect')).'" style="color:#12305A;font-weight:700;text-decoration:underline;">connect your Google Calendar account</a> first so the Google Meet link can be auto-generated and emailed.'
                        )),
                ];
            }

            return [
                TextInput::make('meeting_link')
                    ->label('Google Meet Link')
                    ->url()
                    ->required()
                    ->placeholder('https://meet.google.com/...'),
            ];
        }

        return [
            TextInput::make('location')
                ->label('Office Location')
                ->default(SiteSetting::getValue('office_address', 'Collectorate Building, Dhanbad'))
                ->required(),
            TextInput::make('token_no')
                ->label('Token No. (leave blank to auto-assign)'),
        ];
    }
}
