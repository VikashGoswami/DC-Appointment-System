<?php

namespace App\Models;

use App\Enums\MeetingType;
use App\Support\DateHelper;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int|null $user_id
 * @property int|null $appointment_request_id
 * @property string $action
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property string|null $ip_address
 * @property CarbonInterface|null $created_at
 */
class AuditLog extends Model
{
    public $timestamps = false;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'appointment_request_id',
        'action',
        'old_values',
        'new_values',
        'ip_address',
        'created_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * @return BelongsTo<AppointmentRequest, $this>
     */
    public function appointmentRequest(): BelongsTo
    {
        return $this->belongsTo(AppointmentRequest::class);
    }

    public function humanTitle(): string
    {
        return match ($this->action) {
            'request_submitted' => 'Appointment Request Submitted',
            'notes_updated' => 'Priority & Office Notes Updated',
            'preference_slot_updated' => 'Preference Time Slot Updated',
            'staff_recommended_approval' => 'Forwarded Free Slot to Super Admin',
            'staff_recommended_rejection' => 'Forwarded Rejection Reason to Super Admin',
            'approved' => 'Appointment Approved',
            'approved_override' => 'Appointment Approved (Rule Override)',
            'alternative_suggested' => 'Alternative Slot Suggested to Citizen',
            'proposal_accepted' => 'Citizen Accepted Suggested Slot',
            'proposal_declined' => 'Citizen Declined Suggested Slot',
            'proposal_expired' => 'Suggested Slot Proposal Expired',
            'rejected' => 'Request Not Approved',
            'cancelled' => 'Appointment Cancelled',
            'completed' => 'Meeting Marked Completed',
            'no_show' => 'Marked as No-Show',
            default => ucwords(str_replace('_', ' ', $this->action)),
        };
    }

    public function humanSummary(): ?string
    {
        $new = $this->new_values ?? [];
        $old = $this->old_values ?? [];

        return match ($this->action) {
            'request_submitted' => sprintf(
                'Submitted %s request (Ref: %s).',
                isset($new['meeting_type'])
                    ? (MeetingType::tryFrom((string) $new['meeting_type'])?->label('en') ?? (string) $new['meeting_type'])
                    : 'appointment',
                (string) ($new['ref_no'] ?? ''),
            ),
            'notes_updated' => $this->formatNotesSummary($new),
            'preference_slot_updated' => sprintf(
                'Preference %s (%s) changed from %s to %s.',
                (string) ($new['priority'] ?? ''),
                DateHelper::formatDate($new['preferred_date'] ?? null, 'en'),
                isset($old['preferred_start'], $old['preferred_end'])
                    ? DateHelper::formatSlotRange((string) $old['preferred_start'], (string) $old['preferred_end'])
                    : 'previous time',
                isset($new['preferred_start'], $new['preferred_end'])
                    ? DateHelper::formatSlotRange((string) $new['preferred_start'], (string) $new['preferred_end'])
                    : 'new time',
            ),
            'staff_recommended_approval' => trim(sprintf(
                'Recommended slot: %s, %s.%s',
                DateHelper::formatDate($new['recommended_date'] ?? null, 'en'),
                isset($new['recommended_start'], $new['recommended_end'])
                    ? DateHelper::formatSlotRange((string) $new['recommended_start'], (string) $new['recommended_end'])
                    : '',
                ! empty($new['note']) ? ' Note: '.$new['note'] : '',
            )),
            'staff_recommended_rejection' => ! empty($new['rejection_reason'])
                ? 'Suggested rejection reason: '.$new['rejection_reason']
                : null,
            'approved', 'approved_override' => trim(sprintf(
                'Confirmed for %s, %s.%s',
                DateHelper::formatDate($new['slot_date'] ?? null, 'en'),
                isset($new['start_time'], $new['end_time'])
                    ? DateHelper::formatSlotRange((string) $new['start_time'], (string) $new['end_time'])
                    : '',
                ! empty($new['override_reason']) ? ' Override reason: '.$new['override_reason'] : '',
            )),
            'alternative_suggested' => trim(sprintf(
                'Proposed slot: %s, %s.%s',
                DateHelper::formatDate($new['slot_date'] ?? null, 'en'),
                isset($new['start_time'], $new['end_time'])
                    ? DateHelper::formatSlotRange((string) $new['start_time'], (string) $new['end_time'])
                    : '',
                ! empty($new['reason']) ? ' Reason: '.$new['reason'] : '',
            )),
            'proposal_accepted' => sprintf(
                'Citizen accepted and confirmed slot for %s at %s.',
                DateHelper::formatDate($new['slot_date'] ?? null, 'en'),
                DateHelper::formatTime(isset($new['start_time']) ? (string) $new['start_time'] : null),
            ),
            'proposal_declined' => ! empty($new['note']) ? (string) $new['note'] : 'Request returned to Under Review.',
            'proposal_expired' => 'No response received within 48 hours; request returned to Under Review.',
            'rejected' => ! empty($new['rejection_reason']) ? 'Reason: '.$new['rejection_reason'] : null,
            'cancelled' => trim(sprintf(
                'Cancelled by %s.%s',
                ucfirst((string) ($new['cancelled_by'] ?? 'user')),
                ! empty($new['reason']) ? ' Reason: '.$new['reason'] : '',
            )),
            'completed' => 'Appointment was completed.',
            'no_show' => 'Citizen did not attend the scheduled appointment.',
            default => null,
        };
    }

    /**
     * @param  array<string, mixed>  $new
     */
    private function formatNotesSummary(array $new): string
    {
        $parts = [];
        $parts[] = ! empty($new['is_priority']) ? 'Marked as Priority' : 'Normal priority';

        if (! empty($new['priority_note'])) {
            $parts[] = 'Priority note: '.$new['priority_note'];
        }
        if (! empty($new['admin_remark'])) {
            $parts[] = 'Remark: '.$new['admin_remark'];
        }

        return implode(' · ', $parts);
    }
}
