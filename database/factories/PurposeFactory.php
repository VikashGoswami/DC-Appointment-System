<?php

namespace Database\Factories;

use App\Models\Purpose;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Purpose>
 */
class PurposeFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $en = fake()->unique()->words(2, true);

        return [
            'name_hi' => 'विषय: '.$en,
            'name_en' => ucfirst($en),
            'slug' => Str::slug($en),
            'sort_order' => 1,
            'is_active' => true,
        ];
    }
}
