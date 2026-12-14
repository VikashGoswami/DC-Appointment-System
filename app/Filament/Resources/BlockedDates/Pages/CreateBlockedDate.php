<?php

namespace App\Filament\Resources\BlockedDates\Pages;

use App\Enums\RequestStatus;
use App\Filament\Resources\BlockedDates\BlockedDateResource;
use App\Models\Appointment;
use App\Models\BlockedDate;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\CreateRecord;

class CreateBlockedDate extends CreateRecord
{
    protected static string $resource = BlockedDateResource::class;

    protected function mutateFormDataBeforeCreate(array $data): array
    {
        $data['created_by'] = auth()->id();

        return $data;
    }

    protected function afterCreate(): void
    {
        $record = BlockedDate::query()->findOrFail($this->record->getKey());

        $conflicting = Appointment::query()
            ->whereDate('slot_date', $record->block_date)
            ->whereHas('appointmentRequest', fn ($q) => $q->where('status', RequestStatus::Approved->value))
            ->when($record->meeting_type !== null, fn ($q) => $q->where('meeting_type', $record->meeting_type->value))
            ->when($record->from_time !== null && $record->to_time !== null, function ($q) use ($record): void {
                $q->where('start_time', '<', $record->to_time)
                    ->where('end_time', '>', $record->from_time);
            })
            ->with('appointmentRequest')
            ->get();

        if ($conflicting->isNotEmpty()) {
            $refs = $conflicting->map(fn ($a): string => $a->appointmentRequest->ref_no.' ('.substr((string) $a->start_time, 0, 5).')')->implode(', ');

            Notification::make()
                ->warning()
                ->persistent()
                ->title('Existing approved appointments fall within this blocked slot')
                ->body('Please review or reschedule: '.$refs)
                ->send();
        }
    }
}
