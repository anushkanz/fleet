<?php

namespace App\Modules\Services\Models;

use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $vehicle_id
 * @property int|null $service_type_plan_id
 * @property string $name
 * @property int $interval_km
 * @property int $interval_months
 * @property Carbon $started_on
 * @property int $started_mileage
 * @property Carbon $last_serviced_on
 * @property int $last_serviced_mileage
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read ServiceTypePlan|null $typePlan
 */
class ServicePlan extends Model
{
    protected $fillable = [
        'ulid',
        'vehicle_id',
        'service_type_plan_id',
        'name',
        'interval_km',
        'interval_months',
        'started_on',
        'started_mileage',
        'last_serviced_on',
        'last_serviced_mileage',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (ServicePlan $plan): void {
            if ($plan->ulid === null || $plan->ulid === '') {
                $plan->ulid = (string) Str::ulid();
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
            'interval_km' => 'integer',
            'interval_months' => 'integer',
            'started_on' => 'date',
            'started_mileage' => 'integer',
            'last_serviced_on' => 'date',
            'last_serviced_mileage' => 'integer',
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

    /** @return BelongsTo<ServiceTypePlan, $this> */
    public function typePlan(): BelongsTo
    {
        return $this->belongsTo(ServiceTypePlan::class, 'service_type_plan_id');
    }

    /** @return HasMany<ServiceRecord, $this> */
    public function records(): HasMany
    {
        return $this->hasMany(ServiceRecord::class);
    }
}
