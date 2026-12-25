<?php

namespace App\Modules\Translations\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property string $locale
 * @property string $key
 * @property string $value
 */
class TranslationOverride extends Model
{
    protected $fillable = [
        'locale',
        'key',
        'value',
    ];

    protected static function booted(): void
    {
        static::creating(function (TranslationOverride $override): void {
            if ($override->ulid === null || $override->ulid === '') {
                $override->ulid = (string) Str::ulid();
            }
        });
    }

    public function getRouteKeyName(): string
    {
        return 'ulid';
    }
}
