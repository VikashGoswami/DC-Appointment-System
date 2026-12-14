<?php

namespace Database\Seeders;

use App\Models\BlockedDate;
use Illuminate\Database\Seeder;

class BlockedDateSeeder extends Seeder
{
    public function run(): void
    {
        $year = (int) now('Asia/Kolkata')->format('Y');
        $christmas = "{$year}-12-25";

        BlockedDate::query()->updateOrCreate(
            [
                'block_date' => $christmas,
                'from_time' => null,
                'to_time' => null,
                'meeting_type' => null,
            ],
            [
                'reason' => 'Christmas Holiday (25 December)',
            ],
        );
    }
}
