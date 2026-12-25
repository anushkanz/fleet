<?php

namespace App\Modules\Incidents\Models;

use App\Modules\Incidents\Enums\ClaimStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $incident_id
 * @property ClaimStatus $status
 * @property-read Incident $incident
 */
class IncidentClaim extends Model
{
    protected $fillable = [
        'incident_id',
        'status',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'status' => ClaimStatus::class,
        ];
    }

    /** @return BelongsTo<Incident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }
}
