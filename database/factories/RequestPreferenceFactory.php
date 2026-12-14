<?php

namespace Database\Factories;

use App\Enums\PreferenceState;
use App\Models\AppointmentRequest;
use App\Models\RequestPreference;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<RequestPreference>
 */
class RequestPreferenceFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'appointment_request_id' => AppointmentRequest::factory(),
            'priority' => 1,
            'preferred_date' => now('Asia/Kolkata')->addDays(2)->format('Y-m-d'),
            'preferred_start' => '11:00:00',
            'preferred_end' => '11:15:00',
            'state' => PreferenceState::Open,
        ];
    }
}
