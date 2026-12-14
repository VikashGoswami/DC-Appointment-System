<?php

namespace App\Livewire\Public;

use App\Enums\MeetingType;
use App\Services\SlotAvailabilityService;
use Illuminate\View\View;
use Livewire\Attributes\Modelable;
use Livewire\Component;

class SlotPicker extends Component
{
    #[Modelable]
    public string $date = '';

    public string $selectedStart = '';

    public string $meetingType = 'in_person';

    public int $priority = 1;

    public bool $required = true;

    public string $minDate = '';

    public string $maxDate = '';

    public function render(SlotAvailabilityService $availabilityService): View
    {
        $slots = [];
        $notice = null;

        if ($this->date !== '') {
            $windowErrorKey = $availabilityService->getWindowErrorKey($this->date);
            if ($windowErrorKey !== null) {
                $notice = __($windowErrorKey);
            } else {
                $collection = $availabilityService->getSlots($this->date, MeetingType::from($this->meetingType));
                $locale = app()->getLocale();
                $slots = $collection->map(fn ($slot): array => $slot->toArray($locale))->values()->all();
                if ($slots === []) {
                    $notice = __('booking.slot_reasons.no_slots_day');
                }
            }
        }

        return view('livewire.public.slot-picker', [
            'slots' => $slots,
            'notice' => $notice,
        ]);
    }
}
