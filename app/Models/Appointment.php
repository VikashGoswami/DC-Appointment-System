<?php

namespace App\Models;

use App\Enums\MeetingType;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\AppointmentFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $appointment_request_id
 * @property int|null $request_preference_id
 * @property MeetingType $meeting_type
 * @property CarbonInterface $slot_date
 * @property string $start_time
 * @property string $end_time
 * @property string|null $meeting_link
 * @property string|null $google_event_id
 * @property CarbonInterface|null $link_expires_at
 * @property string|null $location
 * @property string|null $token_no
 * @property bool $is_override
 * @property string|null $override_reason
 * @property int|null $assigned_by
 * @property CarbonInterface|null $reminded_1d_at
 * @property CarbonInterface|null $reminded_2h_at
 * @property CarbonInterface|null $completed_at
 * @property CarbonInterface|null $no_show_at
 * @property-read AppointmentRequest $appointmentRequest
 */
class Appointment extends Model
{
    /** @use HasFactory<AppointmentFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'appointment_request_id',
        'request_preference_id',
        'meeting_type',
        'slot_date',
        'start_time',
        'end_time',
        'meeting_link',
        'google_event_id',
        'link_expires_at',
        'location',
        'token_no',
        'is_override',
        'override_reason',
        'assigned_by',
        'reminded_1d_at',
        'reminded_2h_at',
        'completed_at',
        'no_show_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meeting_type' => MeetingType::class,
            'slot_date' => 'date',
            'link_expires_at' => 'datetime',
            'is_override' => 'boolean',
            'reminded_1d_at' => 'datetime',
            'reminded_2h_at' => 'datetime',
            'completed_at' => 'datetime',
            'no_show_at' => 'datetime',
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
     * @return BelongsTo<RequestPreference, $this>
     */
    public function preference(): BelongsTo
    {
        return $this->belongsTo(RequestPreference::class, 'request_preference_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function startDateTime(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->slot_date->format('Y-m-d').' '.$this->start_time, 'Asia/Kolkata');
    }

    public function endDateTime(): CarbonImmutable
    {
        return CarbonImmutable::parse($this->slot_date->format('Y-m-d').' '.$this->end_time, 'Asia/Kolkata');
    }

    public function isVideoJoinActive(): bool
    {
        if ($this->meeting_type !== MeetingType::Video || empty($this->meeting_link)) {
            return false;
        }

        $now = CarbonImmutable::now('Asia/Kolkata');
        $minutesBefore = config('booking.video_join_minutes_before', 10);

        return $now->greaterThanOrEqualTo($this->startDateTime()->subMinutes($minutesBefore))
            && $now->lessThanOrEqualTo($this->endDateTime()->addMinutes(30));
    }

    public function canMarkNoShow(): bool
    {
        $now = CarbonImmutable::now('Asia/Kolkata');

        return $now->greaterThanOrEqualTo($this->startDateTime()->addMinutes(10));
    }
}
