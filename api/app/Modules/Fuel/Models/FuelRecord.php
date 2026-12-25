<?php

namespace App\Modules\Fuel\Models;

use App\Modules\Expenses\Models\Expense;
use App\Modules\Fuel\Enums\FuelMethod;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property Carbon $fuel_date
 * @property int $vehicle_id
 * @property int $mileage
 * @property int $litres_hundredths
 * @property int $cost_cents
 * @property bool $full_tank
 * @property FuelMethod $method
 * @property string|null $card_last_four
 * @property string|null $coupon_code
 * @property int|null $supplier_id
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read ListItem|null $supplier
 * @property-read Expense|null $expense
 */
class FuelRecord extends Model
{
    protected $fillable = [
        'ulid',
        'fuel_date',
        'vehicle_id',
        'mileage',
        'litres_hundredths',
        'cost_cents',
        'full_tank',
        'method',
        'card_last_four',
        'coupon_code',
        'supplier_id',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (FuelRecord $record): void {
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
            'fuel_date' => 'date',
            'mileage' => 'integer',
            'litres_hundredths' => 'integer',
            'cost_cents' => 'integer',
            'full_tank' => 'boolean',
            'method' => FuelMethod::class,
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

    /** @return BelongsTo<ListItem, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'supplier_id');
    }

    /** @return HasOne<Expense, $this> */
    public function expense(): HasOne
    {
        return $this->hasOne(Expense::class, 'fuel_record_id');
    }
}
