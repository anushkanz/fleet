<?php

namespace App\Modules\Incidents\Models;

use App\Modules\Drivers\Models\Driver;
use App\Modules\Files\Models\StoredFile;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property Carbon $incident_date
 * @property int $vehicle_id
 * @property int $driver_id
 * @property string $place
 * @property string $description
 * @property string $police_station
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read Driver $driver
 * @property-read IncidentFine|null $fine
 * @property-read IncidentClaim|null $claim
 * @property-read Collection<int, StoredFile> $files
 */
class Incident extends Model
{
    protected $fillable = [
        'ulid',
        'incident_date',
        'vehicle_id',
        'driver_id',
        'place',
        'description',
        'police_station',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Incident $incident): void {
            if ($incident->ulid === null || $incident->ulid === '') {
                $incident->ulid = (string) Str::ulid();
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
            'incident_date' => 'date',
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

    /** @return HasOne<IncidentFine, $this> */
    public function fine(): HasOne
    {
        return $this->hasOne(IncidentFine::class);
    }

    /** @return HasOne<IncidentClaim, $this> */
    public function claim(): HasOne
    {
        return $this->hasOne(IncidentClaim::class);
    }

    /** @return BelongsToMany<StoredFile, $this> */
    public function files(): BelongsToMany
    {
        return $this->belongsToMany(StoredFile::class, 'incident_files', 'incident_id', 'stored_file_id')
            ->withTimestamps();
    }
}
