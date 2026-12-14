<?php

namespace App\Filament\Resources\AppointmentRequests\Tables;

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Models\AppointmentRequest;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class AppointmentRequestsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query): Builder => $query
                ->with(['purpose', 'preferences', 'appointment'])
                ->orderByDesc('is_priority')
                ->orderByDesc('created_at'))
            ->columns([
                TextColumn::make('ref_no')
                    ->label('Ref ID')
                    ->searchable()
                    ->sortable()
                    ->weight('bold'),
                IconColumn::make('is_priority')
                    ->label('Priority')
                    ->boolean()
                    ->trueIcon('heroicon-s-star')
                    ->falseIcon('heroicon-o-minus')
                    ->trueColor('warning')
                    ->falseColor('gray'),
                TextColumn::make('name')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('mobile')
                    ->label('Mobile')
                    ->formatStateUsing(fn (AppointmentRequest $record): string => $record->maskedMobile())
                    ->searchable(query: fn (Builder $query, string $search): Builder => $query->where('mobile', 'like', "%{$search}%")),
                TextColumn::make('meeting_type')
                    ->label('Type')
                    ->badge()
                    ->formatStateUsing(fn (MeetingType $state): string => $state === MeetingType::InPerson ? 'In-Person' : 'Video')
                    ->icon(fn (MeetingType $state): string => $state === MeetingType::InPerson ? 'heroicon-o-building-office' : 'heroicon-o-video-camera')
                    ->color(fn (MeetingType $state): string => $state->badgeColor()),
                TextColumn::make('purpose.name_en')
                    ->label('Purpose')
                    ->sortable(),
                TextColumn::make('pref1_date')
                    ->label('Pref 1 Date')
                    ->state(function (AppointmentRequest $record): ?string {
                        $pref1 = $record->preferences->firstWhere('priority', 1);

                        return $pref1?->preferred_date->format('d M Y');
                    }),
                TextColumn::make('status')
                    ->badge()
                    ->formatStateUsing(fn (RequestStatus $state): string => $state->label('en'))
                    ->color(fn (RequestStatus $state): string => $state->badgeColor())
                    ->sortable(),
                TextColumn::make('staff_recommendation')
                    ->label('Staff Forward')
                    ->badge()
                    ->formatStateUsing(function (?string $state, AppointmentRequest $record): string {
                        if ($state === 'approve' && $record->recommended_date !== null) {
                            return 'Approve: '.$record->recommended_date->format('d M').' '.substr((string) $record->recommended_start, 0, 5);
                        }
                        if ($state === 'reject') {
                            return 'Reject Suggested';
                        }

                        return '—';
                    })
                    ->color(fn (?string $state): string => match ($state) {
                        'approve' => 'info',
                        'reject' => 'danger',
                        default => 'gray',
                    }),
                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d M Y, h:i A')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(RequestStatus::cases())->mapWithKeys(fn (RequestStatus $s): array => [$s->value => $s->label('en')])->all()),
                SelectFilter::make('meeting_type')
                    ->options([
                        MeetingType::InPerson->value => 'In-Person',
                        MeetingType::Video->value => 'Video Call',
                    ]),
                TernaryFilter::make('is_priority')
                    ->label('Priority only'),
                SelectFilter::make('staff_recommendation')
                    ->label('Staff Forward')
                    ->options([
                        'approve' => 'Forwarded for Approval',
                        'reject' => 'Forwarded for Rejection',
                    ]),
                Filter::make('preferred_date')
                    ->form([
                        DatePicker::make('date')->label('Preference Date'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        if (empty($data['date'])) {
                            return $query;
                        }

                        return $query->whereHas('preferences', fn (Builder $q): Builder => $q->whereDate('preferred_date', $data['date']));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }
}
