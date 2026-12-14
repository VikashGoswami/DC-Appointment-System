<?php

namespace App\Filament\Resources\BlockedDates\Schemas;

use App\Enums\MeetingType;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Schemas\Schema;

class BlockedDateForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                DatePicker::make('block_date')
                    ->required(),
                TimePicker::make('from_time')
                    ->label('From Time (leave blank for full day)')
                    ->seconds(false)
                    ->nullable(),
                TimePicker::make('to_time')
                    ->label('To Time (leave blank for full day)')
                    ->seconds(false)
                    ->after('from_time')
                    ->nullable(),
                Select::make('meeting_type')
                    ->label('Meeting Type (blank = both)')
                    ->options([
                        MeetingType::InPerson->value => 'In-Person only',
                        MeetingType::Video->value => 'Video Call only',
                    ])
                    ->nullable(),
                TextInput::make('reason')
                    ->maxLength(255)
                    ->required(),
            ]);
    }
}
