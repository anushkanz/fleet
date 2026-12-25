<?php

namespace App\Modules\Parts\Models;

use App\Modules\Parts\Enums\PartKind;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $vehicle_id
 * @property PartKind $kind
 * @property Carbon $fitted_on
 * @property int $fitted_mileage
 * @property string $position
 * @property int $life_km
 * @property int $life_months
 * @property Carbon|null $replaced_at
 * @property int|null $replaced_by_id
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read VehiclePart|null $replacedBy
 */
class VehiclePart extends Model
{
    protected $fillable = [
        'ulid',
        'vehicle_id',
        'kind',
        'fitted_on',
        'fitted_mileage',
        'position',
        'life_km',
        'life_months',
        'replaced_at',
        'replaced_by_id',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (VehiclePart $part): void {
            if ($part->ulid === null || $part->ulid === '') {
                $part->ulid = (string) Str::ulid();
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
            'kind' => PartKind::class,
            'fitted_on' => 'date',
            'fitted_mileage' => 'integer',
            'life_km' => 'integer',
            'life_months' => 'integer',
            'replaced_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function isReplaced(): bool
    {
        return $this->replaced_at !== null;
    }

    public function isCurrent(): bool
    {
        return ! $this->isCancelled() && ! $this->isReplaced();
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<VehiclePart, $this> */
    public function replacedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'replaced_by_id');
    }
}
