<?php

namespace App\Modules\History\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int|null $actor_id
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property Carbon $created_at
 */
class HistoryEntry extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'ulid',
        'actor_id',
        'record_type',
        'record_id',
        'action',
        'old_values',
        'new_values',
        'reason',
        'request_id',
    ];

    protected static function booted(): void
    {
        static::creating(function (HistoryEntry $entry): void {
            if ($entry->ulid === null || $entry->ulid === '') {
                $entry->ulid = (string) Str::ulid();
            }
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
