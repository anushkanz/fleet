<?php

namespace App\Modules\Reminders\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $user_id
 * @property Carbon $sent_on
 */
class DailyEmail extends Model
{
    protected $fillable = [
        'user_id',
        'sent_on',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'sent_on' => 'date',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
