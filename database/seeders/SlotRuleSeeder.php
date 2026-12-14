<?php

namespace Database\Seeders;

use App\Enums\MeetingType;
use App\Models\SlotRule;
use Illuminate\Database\Seeder;

class SlotRuleSeeder extends Seeder
{
    public function run(): void
    {
        // Monday (1) to Saturday (6) are working days; Sunday (0) is off:
        // In-person: 11:00-13:00 (15 min, 5 min buffer)
        // Video: 15:00-17:00 (10 min, 5 min buffer)
        foreach (range(1, 6) as $weekday) {
            SlotRule::query()->updateOrCreate(
                [
                    'meeting_type' => MeetingType::InPerson,
                    'weekday' => $weekday,
                    'start_time' => '11:00:00',
                ],
                [
                    'end_time' => '13:00:00',
                    'duration_min' => 15,
                    'buffer_min' => 5,
                    'max_per_day' => null,
                    'is_active' => true,
                ],
            );

            SlotRule::query()->updateOrCreate(
                [
                    'meeting_type' => MeetingType::Video,
                    'weekday' => $weekday,
                    'start_time' => '15:00:00',
                ],
                [
                    'end_time' => '17:00:00',
                    'duration_min' => 10,
                    'buffer_min' => 5,
                    'max_per_day' => null,
                    'is_active' => true,
                ],
            );
        }
    }
}
