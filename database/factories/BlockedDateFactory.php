<?php

namespace Database\Factories;

use App\Models\BlockedDate;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<BlockedDate>
 */
class BlockedDateFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'block_date' => now('Asia/Kolkata')->addDays(3)->format('Y-m-d'),
            'from_time' => null,
            'to_time' => null,
            'meeting_type' => null,
            'reason' => 'Official tour',
            'created_by' => null,
        ];
    }
}
