<?php

namespace App\Filament\Resources\BlockedDates\Tables;

use App\Enums\MeetingType;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class BlockedDatesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('block_date')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('from_time')
                    ->label('Time Range')
                    ->formatStateUsing(function ($record): string {
                        if ($record->from_time === null || $record->to_time === null) {
                            return 'Full Day';
                        }

                        return substr((string) $record->from_time, 0, 5).' - '.substr((string) $record->to_time, 0, 5);
                    }),
                TextColumn::make('meeting_type')
                    ->formatStateUsing(fn (?MeetingType $state): string => $state ? ($state === MeetingType::InPerson ? 'In-Person' : 'Video') : 'All Types')
                    ->badge(),
                TextColumn::make('reason')
                    ->searchable(),
                TextColumn::make('creator.name')
                    ->label('Created By')
                    ->toggleable(),
            ])
            ->defaultSort('block_date', 'desc')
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
