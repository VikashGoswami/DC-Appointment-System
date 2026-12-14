<?php

namespace App\Filament\Resources\SlotRules;

use App\Filament\Resources\SlotRules\Pages\CreateSlotRule;
use App\Filament\Resources\SlotRules\Pages\EditSlotRule;
use App\Filament\Resources\SlotRules\Pages\ListSlotRules;
use App\Filament\Resources\SlotRules\Schemas\SlotRuleForm;
use App\Filament\Resources\SlotRules\Tables\SlotRulesTable;
use App\Models\SlotRule;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

class SlotRuleResource extends Resource
{
    protected static ?string $model = SlotRule::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedClock;

    protected static string|UnitEnum|null $navigationGroup = 'Configuration';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return SlotRuleForm::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return SlotRulesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListSlotRules::route('/'),
            'create' => CreateSlotRule::route('/create'),
            'edit' => EditSlotRule::route('/{record}/edit'),
        ];
    }
}
