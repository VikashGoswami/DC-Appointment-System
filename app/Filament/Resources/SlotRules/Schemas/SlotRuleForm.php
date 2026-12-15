<?php

namespace App\Filament\Resources\SlotRules\Schemas;

use App\Enums\MeetingType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\TimePicker;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SlotRuleForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('meeting_type')
                    ->options([
                        MeetingType::InPerson->value => 'In-Person',
                        MeetingType::Video->value => 'Video Call',
                    ])
                    ->required(),
                Select::make('weekday')
                    ->options([
                        0 => 'Sunday',
                        1 => 'Monday',
                        2 => 'Tuesday',
                        3 => 'Wednesday',
                        4 => 'Thursday',
                        5 => 'Friday',
                        6 => 'Saturday',
                    ])
                    ->required(),
                TimePicker::make('start_time')
                    ->seconds(false)
                    ->required(),
                TimePicker::make('end_time')
                    ->seconds(false)
                    ->after('start_time')
                    ->required(),
                TextInput::make('duration_min')
                    ->label('Slot Duration (minutes)')
                    ->numeric()
                    ->minValue(5)
                    ->maxValue(120)
                    ->default(15)
                    ->required(),
                TextInput::make('buffer_min')
                    ->label('Buffer (minutes)')
                    ->numeric()
                    ->minValue(0)
                    ->maxValue(60)
                    ->default(5)
                    ->required(),
                TextInput::make('max_per_day')
                    ->label('Daily Cap (optional)')
                    ->numeric()
                    ->minValue(1)
                    ->nullable(),
                Toggle::make('is_active')
                    ->default(true)
                    ->required(),
            ]);
    }
}
