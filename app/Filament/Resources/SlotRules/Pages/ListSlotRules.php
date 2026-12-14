<?php

namespace App\Filament\Resources\SlotRules\Pages;

use App\Filament\Resources\SlotRules\SlotRuleResource;
use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;

class ListSlotRules extends ListRecords
{
    protected static string $resource = SlotRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
