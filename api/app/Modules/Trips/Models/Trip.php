<?php

namespace App\Modules\Trips\Models;

use App\Modules\Drivers\Models\Driver;
use App\Modules\Files\Models\StoredFile;
use App\Modules\Jobs\Models\Job;
use App\Modules\Trips\Enums\MismatchReason;
use App\Modules\Trips\Enums\TripUse;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property Carbon $trip_date
 * @property int $vehicle_id
 * @property int $driver_id
 * @property int $start_mileage
 * @property int $end_mileage
 * @property string $details
 * @property TripUse $use
 * @property int|null $job_id
 * @property MismatchReason|null $mismatch_reason
 * @property int|null $photo_id
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read Driver $driver
 * @property-read Job|null $job
 * @property-read StoredFile|null $photo
 */
class Trip extends Model
{
    protected $fillable = [
        'ulid',
        'trip_date',
        'vehicle_id',
        'driver_id',
        'start_mileage',
        'end_mileage',
        'details',
        'use',
        'job_id',
        'mismatch_reason',
        'photo_id',
        'reviewed_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Trip $trip): void {
            if ($trip->ulid === null || $trip->ulid === '') {
                $trip->ulid = (string) Str::ulid();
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
            'trip_date' => 'date',
            'start_mileage' => 'integer',
            'end_mileage' => 'integer',
            'use' => TripUse::class,
            'mismatch_reason' => MismatchReason::class,
            'reviewed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function isReviewed(): bool
    {
        return $this->reviewed_at !== null;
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

    /** @return BelongsTo<Job, $this> */
    public function job(): BelongsTo
    {
        return $this->belongsTo(Job::class, 'job_id');
    }

    /** @return BelongsTo<StoredFile, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'photo_id');
    }
}
