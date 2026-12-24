<?php

namespace App\Modules\Vehicles\Models;

use App\Modules\Files\Models\StoredFile;
use App\Modules\Vehicles\Enums\VehicleDocumentType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $vehicle_id
 * @property VehicleDocumentType $type
 * @property string $number
 * @property Carbon $starts_on
 * @property Carbon $expires_on
 * @property int $stored_file_id
 * @property bool $current
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read StoredFile $file
 */
class VehicleDocument extends Model
{
    protected $fillable = [
        'ulid',
        'vehicle_id',
        'type',
        'number',
        'starts_on',
        'expires_on',
        'stored_file_id',
        'current',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (VehicleDocument $document): void {
            if ($document->ulid === null || $document->ulid === '') {
                $document->ulid = (string) Str::ulid();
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
            'type' => VehicleDocumentType::class,
            'starts_on' => 'date',
            'expires_on' => 'date',
            'current' => 'boolean',
            'cancelled_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<StoredFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'stored_file_id');
    }
}
