<?php

namespace App\Modules\Services\Models;

use App\Modules\Lists\Models\ListItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $vehicle_type_id
 * @property string $name
 * @property int $interval_km
 * @property int $interval_months
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read ListItem $vehicleType
 */
class ServiceTypePlan extends Model
{
    protected $fillable = [
        'ulid',
        'vehicle_type_id',
        'name',
        'interval_km',
        'interval_months',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (ServiceTypePlan $plan): void {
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
}
