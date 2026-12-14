<?php

namespace App\Models;

use App\Enums\MeetingType;
use Carbon\CarbonInterface;
use Database\Factories\BlockedDateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property CarbonInterface $block_date
 * @property string|null $from_time
 * @property string|null $to_time
 * @property MeetingType|null $meeting_type
 * @property string|null $reason
 * @property int|null $created_by
 */
class BlockedDate extends Model
{
    /** @use HasFactory<BlockedDateFactory> */
    use HasFactory;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'block_date',
        'from_time',
        'to_time',
        'meeting_type',
        'reason',
        'created_by',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'block_date' => 'date',
            'meeting_type' => MeetingType::class,
        ];
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
