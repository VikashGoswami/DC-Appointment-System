<?php

namespace Database\Factories;

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use App\Models\AppointmentRequest;
use App\Models\Purpose;
use App\Services\RefNumberService;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<AppointmentRequest>
 */
class AppointmentRequestFactory extends Factory
{
    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'ref_no' => fn (): string => app(RefNumberService::class)->next(),
            'meeting_type' => MeetingType::InPerson,
            'status' => RequestStatus::Pending,
            'purpose_id' => Purpose::factory(),
            'name' => fake()->name(),
            'email' => fake()->safeEmail(),
            'mobile' => '98'.fake()->numerify('########'),
            'email_verified_at' => now(),
            'description' => fake()->sentence(12),
            'document_path' => null,
            'document_original_name' => null,
            'is_priority' => false,
            'priority_note' => null,
            'admin_remark' => null,
            'rejection_reason' => null,
            'cancelled_by' => null,
            'cancellation_reason' => null,
            'cancelled_at' => null,
            'locale' => 'hi',
            'ip_address' => '127.0.0.1',
        ];
    }

    public function video(): static
    {
        return $this->state(fn (array $attributes): array => [
            'meeting_type' => MeetingType::Video,
        ]);
    }

    public function priority(?string $note = 'Senior citizen'): static
    {
        return $this->state(fn (array $attributes): array => [
            'is_priority' => true,
            'priority_note' => $note,
        ]);
    }
}
