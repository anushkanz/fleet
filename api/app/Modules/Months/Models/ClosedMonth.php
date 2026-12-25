<?php

namespace App\Modules\Months\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $year
 * @property int $month
 * @property Carbon $closed_at
 * @property int $closed_by_user_id
 * @property Carbon|null $reopened_at
 * @property int|null $reopened_by_user_id
 * @property-read User $closedBy
 * @property-read User|null $reopenedBy
 */
class ClosedMonth extends Model
{
    protected $fillable = [
        'ulid',
        'year',
        'month',
        'closed_at',
        'closed_by_user_id',
        'reopened_at',
        'reopened_by_user_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (ClosedMonth $month): void {
            if ($month->ulid === null || $month->ulid === '') {
                $month->ulid = (string) Str::ulid();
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
            'year' => 'integer',
            'month' => 'integer',
            'closed_at' => 'datetime',
            'reopened_at' => 'datetime',
        ];
    }

    public function isClosed(): bool
    {
        return $this->reopened_at === null;
    }

    /** @return BelongsTo<User, $this> */
    public function closedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'closed_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reopenedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reopened_by_user_id');
    }

    /** @return HasMany<MonthChange, $this> */
    public function changes(): HasMany
    {
        return $this->hasMany(MonthChange::class);
    }
}
