<?php

namespace App\Filament\Resources\SlotRules\Tables;

use App\Enums\MeetingType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class SlotRulesTable
{
    private const WEEKDAYS = [
        0 => 'Sunday',
        1 => 'Monday',
        2 => 'Tuesday',
        3 => 'Wednesday',
        4 => 'Thursday',
        5 => 'Friday',
        6 => 'Saturday',
    ];

    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('meeting_type')
                    ->badge()
                    ->formatStateUsing(fn (MeetingType $state): string => $state === MeetingType::InPerson ? 'In-Person' : 'Video')
                    ->color(fn (MeetingType $state): string => $state->badgeColor()),
                TextColumn::make('weekday')
                    ->formatStateUsing(fn (int $state): string => self::WEEKDAYS[$state] ?? (string) $state)
                    ->sortable(),
                TextColumn::make('start_time')
                    ->time('h:i A'),
                TextColumn::make('end_time')
                    ->time('h:i A'),
                TextColumn::make('duration_min')
                    ->suffix(' min'),
                TextColumn::make('buffer_min')
                    ->suffix(' min'),
                TextColumn::make('max_per_day')
                    ->placeholder('Unlimited'),
                IconColumn::make('is_active')
                    ->boolean(),
            ])
            ->defaultSort('weekday')
            ->filters([
                SelectFilter::make('meeting_type')
                    ->options([
                        MeetingType::InPerson->value => 'In-Person',
                        MeetingType::Video->value => 'Video Call',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
