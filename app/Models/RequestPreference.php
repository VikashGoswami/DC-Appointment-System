<?php

namespace App\Models;

use App\Enums\PreferenceState;
use Carbon\CarbonInterface;
use Database\Factories\RequestPreferenceFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $id
 * @property int $appointment_request_id
 * @property int $priority
 * @property CarbonInterface $preferred_date
 * @property string $preferred_start
 * @property string $preferred_end
 * @property PreferenceState $state
 */
class RequestPreference extends Model
{
    /** @use HasFactory<RequestPreferenceFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'appointment_request_id',
        'priority',
        'preferred_date',
        'preferred_start',
        'preferred_end',
        'state',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'priority' => 'integer',
            'preferred_date' => 'date',
            'state' => PreferenceState::class,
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
     * @return HasOne<Appointment, $this>
     */
    public function appointment(): HasOne
    {
        return $this->hasOne(Appointment::class);
    }
}
