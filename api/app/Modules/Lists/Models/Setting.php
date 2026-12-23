<?php

namespace App\Modules\Lists\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * @property list<int> $reminder_days
 * @property string|null $daily_email_time
 * @property bool $second_review
 */
class Setting extends Model
{
    protected $fillable = ['reminder_days', 'daily_email_time', 'second_review'];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'reminder_days' => 'array',
            'second_review' => 'boolean',
        ];
    }

    public static function current(): self
    {
        $setting = self::query()->first();

        if ($setting instanceof self) {
            return $setting;
        }

        return self::query()->create([
            'reminder_days' => [],
            'daily_email_time' => null,
            'second_review' => false,
        ]);
    }
}
