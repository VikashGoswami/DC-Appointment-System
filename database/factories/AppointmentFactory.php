<?php

namespace Database\Factories;

use App\Enums\MeetingType;
use App\Models\Appointment;
use App\Models\AppointmentRequest;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Appointment>
 */
class AppointmentFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'appointment_request_id' => AppointmentRequest::factory(),
            'request_preference_id' => null,
            'meeting_type' => MeetingType::InPerson,
            'slot_date' => now('Asia/Kolkata')->addDays(2)->format('Y-m-d'),
            'start_time' => '11:00:00',
            'end_time' => '11:15:00',
            'meeting_link' => null,
            'google_event_id' => null,
            'link_expires_at' => null,
            'location' => 'DC Office, Collectorate Building, Dhanbad',
            'token_no' => 'T-01',
            'is_override' => false,
            'override_reason' => null,
            'assigned_by' => null,
        ];
    }
}
