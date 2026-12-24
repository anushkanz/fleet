<?php

namespace App\Modules\Imports\Models;

use App\Modules\Imports\Enums\ImportKind;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property ImportKind $kind
 * @property int $imported_by
 * @property Carbon|null $undone_at
 * @property string|null $undo_reason
 */
class SpreadsheetImport extends Model
{
    protected $fillable = [
        'ulid',
        'kind',
        'imported_by',
        'undone_at',
        'undo_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (SpreadsheetImport $import): void {
            if ($import->ulid === null || $import->ulid === '') {
                $import->ulid = (string) Str::ulid();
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
            'kind' => ImportKind::class,
            'undone_at' => 'datetime',
        ];
    }

    public function isUndone(): bool
    {
        return $this->undone_at !== null;
    }

    /** @return HasMany<SpreadsheetImportRecord, $this> */
    public function records(): HasMany
    {
        return $this->hasMany(SpreadsheetImportRecord::class);
    }
}
