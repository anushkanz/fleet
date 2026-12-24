<?php

namespace App\Modules\Jobs\Models;

use App\Modules\Drivers\Models\Driver;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property string $purpose
 * @property string $destination
 * @property Carbon $planned_start
 * @property Carbon $planned_end
 * @property int $vehicle_id
 * @property int $driver_id
 * @property bool $warnings_confirmed
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read Driver $driver
 */
class Job extends Model
{
    protected $table = 'fleet_jobs';

    protected $fillable = [
        'ulid',
        'purpose',
        'destination',
        'planned_start',
        'planned_end',
        'vehicle_id',
        'driver_id',
        'warnings_confirmed',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Job $job): void {
            if ($job->ulid === null || $job->ulid === '') {
                $job->ulid = (string) Str::ulid();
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
            'planned_start' => 'datetime',
            'planned_end' => 'datetime',
            'warnings_confirmed' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<Driver, $this> */
    public function driver(): BelongsTo
    {
        return $this->belongsTo(Driver::class);
    }
}
