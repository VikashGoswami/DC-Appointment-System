<?php

namespace App\Models;

use App\Enums\MeetingType;
use App\Enums\RequestStatus;
use Carbon\CarbonInterface;
use Database\Factories\AppointmentRequestFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property string $ref_no
 * @property MeetingType $meeting_type
 * @property RequestStatus $status
 * @property int $purpose_id
 * @property string $name
 * @property string $email
 * @property string $mobile
 * @property CarbonInterface|null $email_verified_at
 * @property string $description
 * @property string|null $document_path
 * @property string|null $document_original_name
 * @property bool $is_priority
 * @property string|null $priority_note
 * @property string|null $admin_remark
 * @property string|null $staff_recommendation
 * @property int|null $recommended_preference_id
 * @property CarbonInterface|null $recommended_date
 * @property string|null $recommended_start
 * @property string|null $recommended_end
 * @property string|null $recommended_reason
 * @property int|null $recommended_by
 * @property CarbonInterface|null $recommended_at
 * @property string|null $rejection_reason
 * @property string|null $cancelled_by
 * @property string|null $cancellation_reason
 * @property CarbonInterface|null $cancelled_at
 * @property string $locale
 * @property string|null $ip_address
 * @property CarbonInterface|null $created_at
 * @property CarbonInterface|null $updated_at
 * @property-read Purpose|null $purpose
 * @property-read Appointment|null $appointment
 */
class AppointmentRequest extends Model
{
    /** @use HasFactory<AppointmentRequestFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'ref_no',
        'meeting_type',
        'status',
        'purpose_id',
        'name',
        'email',
        'mobile',
        'email_verified_at',
        'description',
        'document_path',
        'document_original_name',
        'is_priority',
        'priority_note',
        'admin_remark',
        'staff_recommendation',
        'recommended_preference_id',
        'recommended_date',
        'recommended_start',
        'recommended_end',
        'recommended_reason',
        'recommended_by',
        'recommended_at',
        'rejection_reason',
        'cancelled_by',
        'cancellation_reason',
        'cancelled_at',
        'locale',
        'ip_address',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meeting_type' => MeetingType::class,
            'status' => RequestStatus::class,
            'email_verified_at' => 'datetime',
            'is_priority' => 'boolean',
            'recommended_date' => 'date',
            'recommended_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function getRouteKeyName(): string
    {
        return 'ref_no';
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', array_map(
            static fn (RequestStatus $status): string => $status->value,
            RequestStatus::activeStatuses(),
        ));
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePriorityFirst(Builder $query): Builder
    {
        return $query->orderByDesc('is_priority')->orderBy('created_at');
    }

    /**
     * @return BelongsTo<Purpose, $this>
     */
    public function purpose(): BelongsTo
    {
        return $this->belongsTo(Purpose::class);
    }

    /**
     * @return HasMany<RequestPreference, $this>
     */
    public function preferences(): HasMany
    {
        return $this->hasMany(RequestPreference::class)->orderBy('priority');
    }

    /**
     * @return HasOne<Appointment, $this>
     */
    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class);
    }

    /**
     * @return HasMany<SlotProposal, $this>
     */
    public function proposals(): HasMany
    {
        return $this->hasMany(SlotProposal::class)->latest('created_at');
    }

    /**
     * @return HasOne<SlotProposal, $this>
     */
    public function latestProposal(): HasOne
    {
        return $this->hasOne(SlotProposal::class)->latestOfMany();
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function recommendedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recommended_by');
    }

    /**
     * @return BelongsTo<RequestPreference, $this>
     */
    public function recommendedPreference(): BelongsTo
    {
        return $this->belongsTo(RequestPreference::class, 'recommended_preference_id');
    }

    /**
     * @return HasMany<AuditLog, $this>
     */
    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class)->latest('created_at');
    }

    public function maskedEmail(): string
    {
        $parts = explode('@', $this->email);
        if (count($parts) !== 2) {
            return '***';
        }

        $local = $parts[0];
        $visible = mb_substr($local, 0, min(2, mb_strlen($local)));

        return $visible.'***@'.$parts[1];
    }

    public function maskedMobile(): string
    {
        $digits = preg_replace('/\D/', '', $this->mobile) ?? '';
        if (strlen($digits) <= 4) {
            return '****';
        }

        return str_repeat('*', strlen($digits) - 4).substr($digits, -4);
    }
}
