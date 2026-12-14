<?php

namespace App\Filament\Resources\SlotRules\Pages;

use App\Filament\Resources\SlotRules\SlotRuleResource;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;

class EditSlotRule extends EditRecord
{
    protected static string $resource = SlotRuleResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
