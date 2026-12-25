<?php

namespace App\Modules\Drivers\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property string $name
 * @property string $contact_details
 * @property string $licence_number
 * @property list<string> $licence_classes
 * @property Carbon $licence_expiry
 * @property bool $not_working
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 */
class Driver extends Model
{
    protected $attributes = [
        'not_working' => false,
    ];

    protected $fillable = [
        'ulid',
        'name',
        'contact_details',
        'licence_number',
        'licence_classes',
        'licence_expiry',
        'not_working',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Driver $driver): void {
            if ($driver->ulid === null || $driver->ulid === '') {
                $driver->ulid = (string) Str::ulid();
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
            'licence_classes' => 'array',
            'licence_expiry' => 'date',
            'not_working' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }
}
