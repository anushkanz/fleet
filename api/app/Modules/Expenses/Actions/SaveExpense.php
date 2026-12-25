<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\Invoice;
use App\Modules\Expenses\Support\ExpenseAccess;
use App\Modules\Expenses\Support\ExpenseLookups;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\Setting;
use App\Modules\Months\Support\MonthLock;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveExpense
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly ExpenseLookups $lookups,
        private readonly MonthLock $months,
    ) {}

    /**
     * @param  array{date: string, vehicle: string, category: string, description: string, amount: int, supplier: string, invoice?: string|null}  $input
     */
    public function create(array $input, User $user, bool $recordHistory = true, bool $checkTotal = true, ?string $reason = null, bool $skipMonthLock = false): Expense
    {
        $write = function () use ($input, $user, $recordHistory, $checkTotal, $reason, $skipMonthLock): Expense {
            $lock = $skipMonthLock ? ['reason' => null, 'months' => []] : $this->months->guard($user, [$input['date']], $reason);
            $expense = $this->write(new Expense, $input);
            $expense->forceFill([
                'entered_by_user_id' => $user->id,
                'needs_second_review' => Setting::current()->second_review,
            ])->save();
            if ($checkTotal) {
                $this->assertInvoiceTotal($expense);
            }
            $expense->load(['vehicle', 'category', 'supplier', 'invoice', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);
            if ($recordHistory) {
                $this->history->handle('expense', (string) $expense->ulid, 'created', null, $this->snapshot($expense), $lock['reason']);
            }
            $this->months->listChange($user, $lock['months'], 'expense', (string) $expense->ulid, 'created', $lock['reason']);

            return $expense;
        };

        return DB::transactionLevel() > 0 ? $write() : DB::transaction($write);
    }

    /**
     * @param  array{date: string, vehicle: string, category: string, description: string, amount: int, supplier: string, invoice?: string|null}  $input
     */
    public function update(Expense $expense, array $input, User $user, bool $recordHistory = true, bool $checkTotal = true, ?string $reason = null, bool $skipMonthLock = false): Expense
    {
        $write = function () use ($expense, $input, $user, $recordHistory, $checkTotal, $reason, $skipMonthLock): Expense {
            $expense = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            $expense->load(['vehicle', 'category', 'supplier', 'invoice.file', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);
            $this->assertEditable($expense, $user);
            $lock = $skipMonthLock ? ['reason' => null, 'months' => []] : $this->months->guard($user, [$expense->expense_date->toDateString(), $input['date']], $reason);

            $old = $this->snapshot($expense);
            $expense = $this->write($expense, $input);
            if ($checkTotal) {
                $this->assertInvoiceTotal($expense);
            }
            $expense->load(['vehicle', 'category', 'supplier', 'invoice.file', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);
            if ($recordHistory) {
                $this->history->handle('expense', (string) $expense->ulid, 'updated', $old, $this->snapshot($expense), $lock['reason']);
            }
            $this->months->listChange($user, $lock['months'], 'expense', (string) $expense->ulid, 'updated', $lock['reason']);

            return $expense;
        };

        return DB::transactionLevel() > 0 ? $write() : DB::transaction($write);
    }

    public function cancel(Expense $expense, string $reason, User $user, bool $recordHistory = true, bool $skipMonthLock = false): Expense
    {
        $write = function () use ($expense, $reason, $user, $recordHistory, $skipMonthLock): Expense {
            $expense = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            $expense->load(['vehicle', 'category', 'supplier', 'invoice.file', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);
            $this->assertEditable($expense, $user);
            $lock = $skipMonthLock ? ['reason' => $reason, 'months' => []] : $this->months->guard($user, [$expense->expense_date->toDateString()], $reason);

            if ($expense->isCancelled()) {
                throw new ConflictHttpException('This expense is already cancelled.');
            }

            if ($recordHistory && $expense->invoice_id !== null) {
                throw new ConflictHttpException('Cancel the invoice to cancel an expense that belongs to it.');
            }

            if ($recordHistory && $expense->incident_fine_id !== null) {
                throw new ConflictHttpException('Cancel the incident to cancel a fine expense.');
            }

            $old = $this->snapshot($expense);
            $expense->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
            $expense->load(['vehicle', 'category', 'supplier', 'invoice.file', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);
            if ($recordHistory) {
                $this->history->handle('expense', (string) $expense->ulid, 'cancelled', $old, $this->snapshot($expense), $reason);
            }
            $this->months->listChange($user, $lock['months'], 'expense', (string) $expense->ulid, 'cancelled', $lock['reason']);

            return $expense;
        };

        return DB::transactionLevel() > 0 ? $write() : DB::transaction($write);
    }

    /** @return array<string, mixed> */
    public function snapshot(Expense $expense): array
    {
        return [
            'date' => $expense->expense_date->toDateString(),
            'vehicle' => $expense->vehicle->ulid,
            'category' => $expense->category->ulid,
            'supplier' => $expense->supplier->ulid,
            'description' => $expense->description,
            'amount' => $expense->amount_cents,
            'invoice' => $expense->invoice?->ulid,
            'invoice_missing' => $expense->invoiceMissing(),
            'cancelled' => $expense->isCancelled(),
            'reviewed' => $expense->isReviewed(),
            'second_reviewed' => $expense->second_reviewed_at !== null,
        ];
    }

    /**
     * @param  array{date: string, vehicle: string, category: string, description: string, amount: int, supplier: string, invoice?: string|null}  $input
     */
    private function write(Expense $expense, array $input): Expense
    {
        $vehicle = $this->lookups->vehicle($input['vehicle']);
        $category = $this->lookups->listItem($input['category'], ListName::ExpenseCategories, 'category', $expense->category_id);
        $supplier = $this->lookups->listItem($input['supplier'], ListName::Suppliers, 'supplier', $expense->supplier_id);
        $invoice = $this->invoice($input['invoice'] ?? null, $supplier->id);

        $expense->fill([
            'expense_date' => $input['date'],
            'vehicle_id' => $vehicle->id,
            'category_id' => $category->id,
            'supplier_id' => $supplier->id,
            'description' => $input['description'],
            'amount_cents' => $input['amount'],
            'invoice_id' => $invoice?->id,
        ])->save();

        return $expense;
    }

    private function invoice(?string $ulid, int $supplierId): ?Invoice
    {
        if ($ulid === null || $ulid === '') {
            return null;
        }

        $invoice = Invoice::query()->where('ulid', $ulid)->first();
        if (! $invoice instanceof Invoice) {
            throw ValidationException::withMessages([
                'invoice' => ['Choose an invoice that exists.'],
            ]);
        }
        if ($invoice->isCancelled()) {
            throw new ConflictHttpException('This invoice is cancelled.');
        }
        if ($invoice->supplier_id !== $supplierId) {
            throw ValidationException::withMessages([
                'invoice' => ['The invoice must use the same supplier as the expense.'],
            ]);
        }

        return $invoice;
    }

    private function assertInvoiceTotal(Expense $expense): void
    {
        if ($expense->invoice_id === null) {
            return;
        }

        $invoice = Invoice::query()->whereKey($expense->invoice_id)->firstOrFail();
        $sum = (int) Expense::query()->where('invoice_id', $invoice->id)->whereNull('cancelled_at')->sum('amount_cents');
        if ($sum !== $invoice->total_cents) {
            throw ValidationException::withMessages([
                'amount' => ['The invoice lines must add up to the total.'],
            ]);
        }
    }

    private function assertEditable(Expense $expense, User $user): void
    {
        if ($expense->isCancelled()) {
            throw new ConflictHttpException('This expense is cancelled.');
        }

        if ($expense->isReviewed() && ! ExpenseAccess::canManage($user)) {
            throw new ConflictHttpException('This expense has been reviewed.');
        }
    }
}
