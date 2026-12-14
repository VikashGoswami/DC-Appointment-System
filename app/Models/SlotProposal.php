<?php

namespace App\Models;

use App\Enums\MeetingType;
use App\Enums\ProposalResponse;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $appointment_request_id
 * @property MeetingType $meeting_type
 * @property CarbonInterface $slot_date
 * @property string $start_time
 * @property string $end_time
 * @property string|null $reason
 * @property string $token
 * @property ProposalResponse $response
 * @property CarbonInterface $expires_at
 * @property CarbonInterface|null $responded_at
 * @property int|null $proposed_by
 * @property-read AppointmentRequest $appointmentRequest
 */
class SlotProposal extends Model
{
    /**
     * @var list<string>
     */
    protected $fillable = [
        'appointment_request_id',
        'meeting_type',
        'slot_date',
        'start_time',
        'end_time',
        'reason',
        'token',
        'response',
        'expires_at',
        'responded_at',
        'proposed_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meeting_type' => MeetingType::class,
            'slot_date' => 'date',
            'response' => ProposalResponse::class,
            'expires_at' => 'datetime',
            'responded_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AppointmentRequest, $this>
     */
    public function appointmentRequest(): BelongsTo
    {
        return $this->belongsTo(AppointmentRequest::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function proposer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'proposed_by');
    }

    public function isPending(): bool
    {
        return $this->response === ProposalResponse::Pending && $this->expires_at->isFuture();
    }
}
