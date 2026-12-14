<?php

namespace App\Filament\Widgets;

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Filament\Resources\AppointmentRequests\AppointmentRequestResource;
use App\Models\Appointment;
use App\Models\User;
use App\Services\AppointmentDecisionService;
use App\Services\BookingException;
use App\Support\DateHelper;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class TodayAppointments extends TableWidget
{
    protected static ?int $sort = 2;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        $today = now('Asia/Kolkata')->format('Y-m-d');

        return $table
            ->heading("Today's Appointments")
            ->query(fn (): Builder => Appointment::query()
                ->whereDate('slot_date', $today)
                ->with(['appointmentRequest.purpose'])
                ->orderBy('start_time'))
            ->columns([
                TextColumn::make('start_time')
                    ->label('Time')
                    ->formatStateUsing(fn (Appointment $record): string => DateHelper::formatSlotRange($record->start_time, $record->end_time)),
                TextColumn::make('appointmentRequest.ref_no')->label('Ref ID')->weight('bold'),
                TextColumn::make('appointmentRequest.name')->label('Citizen'),
                TextColumn::make('meeting_type')
                    ->badge()
                    ->formatStateUsing(fn (MeetingType $state): string => $state === MeetingType::InPerson ? 'In-Person' : 'Video')
                    ->color(fn (MeetingType $state): string => $state->badgeColor()),
                TextColumn::make('appointmentRequest.status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (RequestStatus $state): string => $state->label('en'))
                    ->color(fn (RequestStatus $state): string => $state->badgeColor()),
            ])
            ->recordActions([
                Action::make('view')
                    ->label('Open')
                    ->url(fn (Appointment $record): string => AppointmentRequestResource::getUrl('view', ['record' => $record->appointmentRequest])),
                Action::make('complete')
                    ->label('Complete')
                    ->color('success')
                    ->requiresConfirmation()
                    ->visible(fn (Appointment $record): bool => $record->appointmentRequest->status === RequestStatus::Approved)
                    ->action(function (Appointment $record): void {
                        /** @var User|null $actor */
                        $actor = auth()->user();
                        if ($actor === null) {
                            return;
                        }
                        app(AppointmentDecisionService::class)->complete($record->appointmentRequest, $actor);
                        Notification::make()->success()->title('Marked completed')->send();
                    }),
                Action::make('noShow')
                    ->label('No-Show')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->visible(fn (Appointment $record): bool => $record->appointmentRequest->status === RequestStatus::Approved)
                    ->action(function (Appointment $record): void {
                        /** @var User|null $actor */
                        $actor = auth()->user();
                        if ($actor === null) {
                            return;
                        }
                        try {
                            app(AppointmentDecisionService::class)->markNoShow($record->appointmentRequest, $actor);
                            Notification::make()->success()->title('Marked no-show')->send();
                        } catch (BookingException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ]);
    }
}
