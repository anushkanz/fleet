<?php

namespace App\Modules\Vehicles\Models;

use App\Modules\Lists\Models\ListItem;
use App\Modules\Services\Models\ServicePlan;
use App\Modules\Vehicles\Enums\VehicleStatus;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property string $registration_number
 * @property string $registration_key
 * @property int $vehicle_type_id
 * @property int $vehicle_group_id
 * @property int $fuel_type_id
 * @property string $ownership
 * @property VehicleStatus $status
 * @property int $tank_size
 * @property int $current_mileage
 * @property int|null $weekly_quota_hundredths
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read ListItem $vehicleType
 * @property-read ListItem $vehicleGroup
 * @property-read ListItem $fuelType
 * @property-read Collection<int, ServicePlan> $servicePlans
 */
class Vehicle extends Model
{
    protected $fillable = [
        'ulid',
        'registration_number',
        'registration_key',
        'vehicle_type_id',
        'vehicle_group_id',
        'fuel_type_id',
        'ownership',
        'status',
        'tank_size',
        'current_mileage',
        'weekly_quota_hundredths',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Vehicle $vehicle): void {
            if ($vehicle->ulid === null || $vehicle->ulid === '') {
                $vehicle->ulid = (string) Str::ulid();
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
            'status' => VehicleStatus::class,
            'tank_size' => 'integer',
            'current_mileage' => 'integer',
            'weekly_quota_hundredths' => 'integer',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    /** @return BelongsTo<ListItem, $this> */
    public function vehicleType(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'vehicle_type_id');
    }

    /** @return BelongsTo<ListItem, $this> */
    public function vehicleGroup(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'vehicle_group_id');
    }

    /** @return BelongsTo<ListItem, $this> */
    public function fuelType(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'fuel_type_id');
    }

    /** @return HasMany<VehicleDocument, $this> */
    public function documents(): HasMany
    {
        return $this->hasMany(VehicleDocument::class);
    }

    /** @return HasMany<ServicePlan, $this> */
    public function servicePlans(): HasMany
    {
        return $this->hasMany(ServicePlan::class);
    }
}
