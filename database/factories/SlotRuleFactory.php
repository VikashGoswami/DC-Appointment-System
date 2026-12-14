<?php

namespace Database\Factories;

use App\Enums\MeetingType;
use App\Models\SlotRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SlotRule>
 */
class SlotRuleFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'meeting_type' => MeetingType::InPerson,
            'weekday' => 1,
            'start_time' => '11:00:00',
            'end_time' => '13:00:00',
            'duration_min' => 15,
            'buffer_min' => 5,
            'max_per_day' => null,
            'is_active' => true,
        ];
    }
}
