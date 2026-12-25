<?php

namespace App\Modules\Expenses\Models;

use App\Modules\Files\Models\StoredFile;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Repairs\Models\Repair;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property int $supplier_id
 * @property string $invoice_number
 * @property Carbon $invoice_date
 * @property int $total_cents
 * @property int $file_id
 * @property int|null $repair_id
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read ListItem $supplier
 * @property-read StoredFile $file
 * @property-read Repair|null $repair
 */
class Invoice extends Model
{
    protected $fillable = [
        'ulid',
        'supplier_id',
        'invoice_number',
        'invoice_date',
        'total_cents',
        'file_id',
        'repair_id',
        'reviewed_at',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Invoice $invoice): void {
            if ($invoice->ulid === null || $invoice->ulid === '') {
                $invoice->ulid = (string) Str::ulid();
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
            'invoice_date' => 'date',
            'total_cents' => 'integer',
            'reviewed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function isReviewed(): bool
    {
        $open = $this->expenses->reject(fn (Expense $expense): bool => $expense->isCancelled());
        if ($open->isEmpty()) {
            return $this->reviewed_at !== null;
        }

        return $open->every(fn (Expense $expense): bool => $expense->isReviewed());
    }

    public function hasReviewedExpense(): bool
    {
        return $this->expenses
            ->reject(fn (Expense $expense): bool => $expense->isCancelled())
            ->contains(fn (Expense $expense): bool => $expense->isReviewed());
    }

    /** @return BelongsTo<ListItem, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'supplier_id');
    }

    /** @return BelongsTo<StoredFile, $this> */
    public function file(): BelongsTo
    {
        return $this->belongsTo(StoredFile::class, 'file_id');
    }

    /** @return HasMany<Expense, $this> */
    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class)->orderBy('id');
    }

    /** @return BelongsTo<Repair, $this> */
    public function repair(): BelongsTo
    {
        return $this->belongsTo(Repair::class);
    }
}
