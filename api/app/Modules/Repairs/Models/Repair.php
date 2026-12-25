<?php

namespace App\Modules\Repairs\Models;

use App\Modules\Expenses\Models\Invoice;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $vehicle_id
 * @property int $garage_id
 * @property Carbon $started_on
 * @property Carbon|null $ended_on
 * @property string $work_done
 * @property string $parts
 * @property Carbon|null $closed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read ListItem $garage
 */
class Repair extends Model
{
    protected $fillable = [
        'ulid',
        'vehicle_id',
        'garage_id',
        'started_on',
        'ended_on',
        'work_done',
        'parts',
        'closed_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Repair $repair): void {
            if ($repair->ulid === null || $repair->ulid === '') {
                $repair->ulid = (string) Str::ulid();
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
            'started_on' => 'date',
            'ended_on' => 'date',
            'closed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function isClosed(): bool
    {
        return $this->closed_at !== null;
    }

    public function isOpen(): bool
    {
        return ! $this->isCancelled() && ! $this->isClosed();
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<ListItem, $this> */
    public function garage(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'garage_id');
    }

    /** @return HasMany<Invoice, $this> */
    public function invoices(): HasMany
    {
        return $this->hasMany(Invoice::class);
    }
}
