<?php

namespace Database\Seeders;

use App\Models\Purpose;
use Illuminate\Database\Seeder;

class PurposeSeeder extends Seeder
{
    public function run(): void
    {
        $purposes = [
            ['slug' => 'complaint', 'name_hi' => 'शिकायत', 'name_en' => 'Complaint', 'sort_order' => 1],
            ['slug' => 'land-matter', 'name_hi' => 'भूमि संबंधी', 'name_en' => 'Land matter', 'sort_order' => 2],
            ['slug' => 'certificate', 'name_hi' => 'प्रमाणपत्र', 'name_en' => 'Certificate', 'sort_order' => 3],
            ['slug' => 'other', 'name_hi' => 'अन्य', 'name_en' => 'Other', 'sort_order' => 4],
        ];

        foreach ($purposes as $purpose) {
            Purpose::query()->updateOrCreate(
                ['slug' => $purpose['slug']],
                [
                    'name_hi' => $purpose['name_hi'],
                    'name_en' => $purpose['name_en'],
                    'sort_order' => $purpose['sort_order'],
                    'is_active' => true,
                ],
            );
        }
    }
}
