<?php

namespace App\Modules\Incidents\Models;

use App\Modules\Expenses\Models\Expense;
use App\Modules\Files\Models\StoredFile;
use App\Modules\Incidents\Enums\FineIssuedBy;
use App\Modules\Incidents\Enums\FineStatus;
use App\Modules\Lists\Models\ListItem;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property int $incident_id
 * @property int $amount_cents
 * @property FineIssuedBy $issued_by
 * @property int $supplier_id
 * @property int $photo_file_id
 * @property FineStatus $status
 * @property string|null $close_details
 * @property-read Incident $incident
 * @property-read ListItem $supplier
 * @property-read StoredFile $photo
 * @property-read Expense|null $expense
 */
class IncidentFine extends Model
{
    protected $fillable = [
        'incident_id',
        'amount_cents',
        'issued_by',
        'supplier_id',
        'photo_file_id',
        'status',
        'close_details',
    ];

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'amount_cents' => 'integer',
            'issued_by' => FineIssuedBy::class,
            'status' => FineStatus::class,
        ];
    }

    /** @return BelongsTo<Incident, $this> */
    public function incident(): BelongsTo
    {
        return $this->belongsTo(Incident::class);
    }

    /** @return BelongsTo<ListItem, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'supplier_id');
    }

    /** @return BelongsTo<StoredFile, $this> */
    public function photo(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'photo_file_id');
    }

    /** @return HasOne<Expense, $this> */
    public function expense(): HasOne
    {
        return $this->hasOne(Expense::class, 'incident_fine_id');
    }
}
