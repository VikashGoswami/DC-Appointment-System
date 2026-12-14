<?php

namespace App\Models;

use App\Enums\MeetingType;
use Database\Factories\SlotRuleFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property MeetingType $meeting_type
 * @property int $weekday
 * @property string $start_time
 * @property string $end_time
 * @property int $duration_min
 * @property int $buffer_min
 * @property int|null $max_per_day
 * @property bool $is_active
 */
class SlotRule extends Model
{
    /** @use HasFactory<SlotRuleFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'meeting_type',
        'weekday',
        'start_time',
        'end_time',
        'duration_min',
        'buffer_min',
        'max_per_day',
        'is_active',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'meeting_type' => MeetingType::class,
            'weekday' => 'integer',
            'duration_min' => 'integer',
            'buffer_min' => 'integer',
            'max_per_day' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }
}
