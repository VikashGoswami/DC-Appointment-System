<?php

namespace App\Filament\Widgets;

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Filament\Resources\AppointmentRequests\AppointmentRequestResource;
use App\Models\AppointmentRequest;
use Filament\Actions\Action;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget;
use Illuminate\Database\Eloquent\Builder;

class PendingRequests extends TableWidget
{
    protected static ?int $sort = 3;

    protected int|string|array $columnSpan = 'full';

    public function table(Table $table): Table
    {
        return $table
            ->heading('Pending Requests (Priority First)')
            ->query(fn (): Builder => AppointmentRequest::query()
                ->where('status', RequestStatus::Pending->value)
                ->with(['purpose', 'preferences'])
                ->orderByDesc('is_priority')
                ->orderBy('created_at'))
            ->columns([
                TextColumn::make('ref_no')->label('Ref ID')->weight('bold'),
                IconColumn::make('is_priority')->label('Priority')->boolean(),
                TextColumn::make('name'),
                TextColumn::make('meeting_type')
                    ->badge()
                    ->formatStateUsing(fn (MeetingType $state): string => $state === MeetingType::InPerson ? 'In-Person' : 'Video')
                    ->color(fn (MeetingType $state): string => $state->badgeColor()),
                TextColumn::make('purpose.name_en')->label('Purpose'),
                TextColumn::make('staff_recommendation')
                    ->label('Staff Forward')
                    ->badge()
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'approve' => 'Forward: Approve',
                        'reject' => 'Forward: Reject',
                        default => 'Pending Staff',
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'approve' => 'info',
                        'reject' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')->since()->label('Submitted'),
            ])
            ->recordActions([
                Action::make('review')
                    ->label('Review')
                    ->url(fn (AppointmentRequest $record): string => AppointmentRequestResource::getUrl('view', ['record' => $record])),
            ]);
    }
}
