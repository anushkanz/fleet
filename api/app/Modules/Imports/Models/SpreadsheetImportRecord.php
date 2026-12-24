<?php

namespace App\Modules\Imports\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $spreadsheet_import_id
 * @property string $record_type
 * @property string $record_ulid
 */
class SpreadsheetImportRecord extends Model
{
    protected $fillable = [
        'spreadsheet_import_id',
        'record_type',
        'record_ulid',
    ];

    /** @return BelongsTo<SpreadsheetImport, $this> */
    public function import(): BelongsTo
    {
        return $this->belongsTo(SpreadsheetImport::class, 'spreadsheet_import_id');
    }
}
