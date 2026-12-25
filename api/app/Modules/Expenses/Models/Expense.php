<?php

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Lists\Models\ListItem;
use App\Modules\Vehicles\Models\Vehicle;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * @property string|null $ulid
 * @property Carbon $expense_date
 * @property int $vehicle_id
 * @property int $category_id
 * @property int $supplier_id
 * @property string $description
 * @property int $amount_cents
 * @property int|null $invoice_id
 * @property int|null $fuel_record_id
 * @property int|null $incident_fine_id
 * @property int|null $entered_by_user_id
 * @property int|null $reviewed_by_user_id
 * @property bool $needs_second_review
 * @property Carbon|null $reviewed_at
 * @property Carbon|null $second_reviewed_at
 * @property int|null $second_reviewed_by_user_id
 * @property Carbon|null $cancelled_at
 * @property string|null $cancellation_reason
 * @property-read Vehicle $vehicle
 * @property-read ListItem $category
 * @property-read ListItem $supplier
 * @property-read Invoice|null $invoice
 * @property-read User|null $enteredBy
 * @property-read User|null $reviewedBy
 * @property-read User|null $secondReviewedBy
 */
class Expense extends Model
{
    protected $fillable = [
        'ulid',
        'expense_date',
        'vehicle_id',
        'category_id',
        'supplier_id',
        'description',
        'amount_cents',
        'invoice_id',
        'fuel_record_id',
        'incident_fine_id',
        'entered_by_user_id',
        'reviewed_by_user_id',
        'needs_second_review',
        'reviewed_at',
        'second_reviewed_at',
        'second_reviewed_by_user_id',
        'cancelled_at',
        'cancellation_reason',
    ];

    protected static function booted(): void
    {
        static::creating(function (Expense $expense): void {
            if ($expense->ulid === null || $expense->ulid === '') {
                $expense->ulid = (string) Str::ulid();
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
            'expense_date' => 'date',
            'amount_cents' => 'integer',
            'needs_second_review' => 'boolean',
            'reviewed_at' => 'datetime',
            'second_reviewed_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    public function isCancelled(): bool
    {
        return $this->cancelled_at !== null;
    }

    public function isReviewed(): bool
    {
        return $this->reviewed_at !== null;
    }

    public function needsReview(): bool
    {
        return ! $this->isCancelled() && ! $this->isReviewed();
    }

    public function needsSecondReview(): bool
    {
        return ! $this->isCancelled()
            && $this->isReviewed()
            && $this->needs_second_review
            && $this->second_reviewed_at === null;
    }

    public function isFullyReviewed(): bool
    {
        return ! $this->isCancelled() && $this->isReviewed() && ! $this->needsSecondReview();
    }

    public function isUnreviewed(): bool
    {
        return ! $this->isCancelled() && ! $this->isFullyReviewed();
    }

    public function samePersonEnteredAndReviewed(): bool
    {
        if ($this->entered_by_user_id === null) {
            return false;
        }

        return $this->entered_by_user_id === $this->reviewed_by_user_id
            || $this->entered_by_user_id === $this->second_reviewed_by_user_id;
    }

    public function invoiceMissing(): bool
    {
        return $this->invoice_id === null && ! $this->isCancelled();
    }

    /** @return BelongsTo<Vehicle, $this> */
    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    /** @return BelongsTo<ListItem, $this> */
    public function category(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'category_id');
    }

    /** @return BelongsTo<ListItem, $this> */
    public function supplier(): BelongsTo
    {
        return $this->belongsTo(ListItem::class, 'supplier_id');
    }

    /** @return BelongsTo<Invoice, $this> */
    public function invoice(): BelongsTo
    {
        return $this->belongsTo(Invoice::class);
    }

    /** @return BelongsTo<User, $this> */
    public function enteredBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'entered_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by_user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function secondReviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'second_reviewed_by_user_id');
    }
}
