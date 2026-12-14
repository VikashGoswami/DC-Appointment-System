<?php

namespace App\Filament\Pages;

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use App\Models\Purpose;
use App\Models\User;
use App\Services\AppointmentDecisionService;
use App\Services\BookingException;
use App\Services\RefNumberService;
use App\Services\SlotAvailabilityService;
use BackedEnum;
use Carbon\CarbonImmutable;
use Filament\Actions\Action;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Collection;

class CalendarPage extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCalendarDays;

    protected static ?string $navigationLabel = 'Calendar';

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.pages.calendar-page';

    public string $viewMode = 'day';

    public string $currentDate = '';

    public function mount(): void
    {
        $this->currentDate = now('Asia/Kolkata')->format('Y-m-d');
    }

    public function previousPeriod(): void
    {
        $date = CarbonImmutable::parse($this->currentDate, 'Asia/Kolkata');
        $this->currentDate = ($this->viewMode === 'week' ? $date->subWeek() : $date->subDay())->format('Y-m-d');
    }

    public function nextPeriod(): void
    {
        $date = CarbonImmutable::parse($this->currentDate, 'Asia/Kolkata');
        $this->currentDate = ($this->viewMode === 'week' ? $date->addWeek() : $date->addDay())->format('Y-m-d');
    }

    public function goToday(): void
    {
        $this->currentDate = now('Asia/Kolkata')->format('Y-m-d');
    }

    /**
     * @return Collection<int, array{date: string, label: string, appointments: Collection<int, mixed>, free_in_person: int, free_video: int}>
     */
    public function getDaysProperty(): Collection
    {
        $base = CarbonImmutable::parse($this->currentDate, 'Asia/Kolkata');
        $dates = $this->viewMode === 'week'
            ? collect(range(0, 6))->map(fn (int $offset): CarbonImmutable => $base->startOfWeek()->addDays($offset))
            : collect([$base]);

        $startStr = $dates->first()->format('Y-m-d');
        $endStr = $dates->last()->format('Y-m-d');

        $appointments = Appointment::query()
            ->whereBetween('slot_date', [$startStr, $endStr])
            ->with(['appointmentRequest.purpose'])
            ->orderBy('start_time')
            ->get()
            ->groupBy(fn (Appointment $a): string => $a->slot_date->format('Y-m-d'));

        $availability = app(SlotAvailabilityService::class);

        return $dates->map(function (CarbonImmutable $d) use ($appointments, $availability): array {
            $dStr = $d->format('Y-m-d');

            return [
                'date' => $dStr,
                'label' => $d->format('D, d M Y'),
                'appointments' => $appointments->get($dStr, collect())->values(),
                'free_in_person' => $availability->getSlots($dStr, MeetingType::InPerson)->where('status', 'free')->count(),
                'free_video' => $availability->getSlots($dStr, MeetingType::Video)->where('status', 'free')->count(),
            ];
        });
    }

    protected function getHeaderActions(): array
    {
        /** @var User|null $user */
        $user = auth()->user();

        return [
            Action::make('createOverrideAppointment')
                ->label('Manual Override Appointment')
                ->icon('heroicon-o-plus-circle')
                ->visible(fn (): bool => $user !== null && $user->isSuperAdmin())
                ->form([
                    TextInput::make('name')->label('Citizen Name')->required(),
                    TextInput::make('email')->email()->required(),
                    TextInput::make('mobile')->required(),
                    Select::make('purpose_id')
                        ->label('Purpose')
                        ->options(fn (): array => Purpose::query()->active()->pluck('name_en', 'id')->all())
                        ->required(),
                    Select::make('meeting_type')
                        ->options([
                            MeetingType::InPerson->value => 'In-Person',
                            MeetingType::Video->value => 'Video Call',
                        ])
                        ->required(),
                    TimePicker::make('start_time')->seconds(false)->required(),
                    TimePicker::make('end_time')->seconds(false)->after('start_time')->required(),
                    TextInput::make('meeting_link')->label('Meet Link (for Video)')->url()->nullable(),
                    TextInput::make('location')->label('Location (for In-Person)')->nullable(),
                    Textarea::make('override_reason')->label('Override Reason')->required(),
                ])
                ->action(function (array $data) use ($user): void {
                    $req = AppointmentRequest::query()->create([
                        'ref_no' => app(RefNumberService::class)->next(),
                        'meeting_type' => $data['meeting_type'],
                        'status' => RequestStatus::Pending,
                        'purpose_id' => $data['purpose_id'],
                        'name' => $data['name'],
                        'email' => mb_strtolower(trim((string) $data['email'])),
                        'mobile' => $data['mobile'],
                        'email_verified_at' => now(),
                        'description' => 'Manual override appointment: '.$data['override_reason'],
                        'is_priority' => true,
                        'priority_note' => 'Manual override',
                        'locale' => 'hi',
                    ]);

                    try {
                        app(AppointmentDecisionService::class)->approve(
                            request: $req,
                            slotDate: $this->currentDate,
                            startTime: (string) $data['start_time'],
                            endTime: (string) $data['end_time'],
                            actor: $user,
                            meetLink: $data['meeting_link'] ?? null,
                            location: $data['location'] ?? null,
                            isOverride: true,
                            overrideReason: (string) $data['override_reason'],
                        );

                        Notification::make()->success()->title('Manual override appointment created: '.$req->ref_no)->send();
                    } catch (BookingException $e) {
                        $req->delete();
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),
        ];
    }
}
