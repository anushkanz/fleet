<?php

namespace App\Modules\Months\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $closed_month_id
 * @property string $record_type
 * @property string $record_id
 * @property string $action
 * @property string $reason
 * @property int $actor_id
 * @property Carbon $created_at
 * @property-read ClosedMonth $closedMonth
 * @property-read User $actor
 */
class MonthChange extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'ulid',
        'closed_month_id',
        'record_type',
        'record_id',
        'action',
        'reason',
        'actor_id',
        'created_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (MonthChange $change): void {
            if ($change->ulid === null || $change->ulid === '') {
                $change->ulid = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<ClosedMonth, $this> */
    public function closedMonth(): BelongsTo
    {
        return $this->belongsTo(ClosedMonth::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
