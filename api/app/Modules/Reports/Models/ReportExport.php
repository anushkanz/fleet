<?php

namespace App\Modules\Reports\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $user_id
 * @property string $report
 * @property string $format
 * @property bool $include_charts
 * @property Carbon $from_date
 * @property Carbon $to_date
 * @property string|null $vehicle
 * @property string|null $vehicle_group
 * @property string|null $driver
 * @property string $status
 * @property string|null $disk
 * @property string|null $path
 * @property string|null $original_name
 * @property string|null $mime
 * @property string|null $failure_message
 * @property Carbon|null $ready_at
 * @property Carbon $expires_at
 * @property-read User $user
 */
class ReportExport extends Model
{
    protected $fillable = [
        'ulid',
        'user_id',
        'report',
        'format',
        'include_charts',
        'from_date',
        'to_date',
        'vehicle',
        'vehicle_group',
        'driver',
        'status',
        'disk',
        'path',
        'original_name',
        'mime',
        'failure_message',
        'ready_at',
        'expires_at',
    ];

    protected static function booted(): void
    {
        static::creating(function (ReportExport $export): void {
            if ($export->ulid === null || $export->ulid === '') {
                $export->ulid = (string) Str::ulid();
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
            'include_charts' => 'boolean',
            'from_date' => 'date',
            'to_date' => 'date',
            'ready_at' => 'datetime',
            'expires_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isReady(): bool
    {
        return $this->status === 'ready' && $this->path !== null && $this->expires_at->isFuture();
    }

    /** @return array<string, mixed> */
    public function payload(): array
    {
        return [
            'id' => $this->ulid,
            'report' => $this->report,
            'format' => $this->format,
            'include_charts' => $this->include_charts,
            'from' => $this->from_date->toDateString(),
            'to' => $this->to_date->toDateString(),
            'vehicle' => $this->vehicle,
            'group' => $this->vehicle_group,
            'driver' => $this->driver,
            'status' => $this->expires_at->isPast() && $this->status === 'ready' ? 'expired' : $this->status,
            'original_name' => $this->original_name,
            'failure_message' => $this->failure_message,
            'ready_at' => $this->ready_at?->toIso8601String(),
            'expires_at' => $this->expires_at->toIso8601String(),
        ];
    }
}
