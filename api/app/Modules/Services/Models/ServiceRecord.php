<?php

namespace App\Modules\Services\Models;

use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $vehicle_id
 * @property int $service_plan_id
 * @property Carbon $serviced_on
 * @property int $mileage
 * @property string $work_done
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read ServicePlan $plan
 */
class ServiceRecord extends Model
{
    protected $fillable = [
        'ulid',
        'vehicle_id',
        'service_plan_id',
        'serviced_on',
        'mileage',
        'work_done',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (ServiceRecord $record): void {
            if ($record->ulid === null || $record->ulid === '') {
                $record->ulid = (string) Str::ulid();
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
            'serviced_on' => 'date',
            'mileage' => 'integer',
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

    /** @return BelongsTo<ServicePlan, $this> */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(ServicePlan::class, 'service_plan_id');
    }
}
