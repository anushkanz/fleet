<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\Invoice;
use App\Modules\Expenses\Support\ExpenseAccess;
use App\Modules\Expenses\Support\ExpenseLookups;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Months\Support\MonthLock;
use App\Modules\Repairs\Models\Repair;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class SaveInvoice
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly ExpenseLookups $lookups,
        private readonly SaveExpense $expenses,
        private readonly MonthLock $months,
    ) {}

    /**
     * @param  array{supplier: string, number: string, date: string, total: int, file: string, lines?: list<array{vehicle: string, category: string, description: string, amount: int}>, expenses?: list<string>, repair?: string|null, reason?: string|null}  $input
     * @return array{0: Invoice, 1: list<string>}
     */
    public function create(array $input, User $user): array
    {
        return DB::transaction(function () use ($input, $user): array {
            $lock = $this->months->guard($user, $this->datesFor($input), $input['reason'] ?? null);
            $invoice = $this->write(new Invoice, $input);
            $this->attachRepair($invoice, $input);
            $this->syncLines($invoice, $input, $user);
            $this->assertAddsUp($invoice);
            $invoice->load(['supplier', 'file', 'repair', 'expenses.vehicle', 'expenses.category', 'expenses.supplier', 'expenses.enteredBy', 'expenses.reviewedBy', 'expenses.secondReviewedBy']);
            $this->assertRepairVehicles($invoice);
            $this->history->handle('invoice', (string) $invoice->ulid, 'created', null, $this->snapshot($invoice), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'invoice', (string) $invoice->ulid, 'created', $lock['reason']);

            return [$invoice, $this->warnings($invoice)];
        });
    }

    /**
     * @param  array{supplier: string, number: string, date: string, total: int, file: string, lines?: list<array{vehicle: string, category: string, description: string, amount: int}>, expenses?: list<string>, reason?: string|null}  $input
     * @return array{0: Invoice, 1: list<string>}
     */
    public function update(Invoice $invoice, array $input, User $user): array
    {
        return DB::transaction(function () use ($invoice, $input, $user): array {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $invoice->load(['supplier', 'file', 'repair', 'expenses.vehicle', 'expenses.category', 'expenses.supplier', 'expenses.enteredBy', 'expenses.reviewedBy', 'expenses.secondReviewedBy']);
            $this->assertEditable($invoice, $user);
            $lock = $this->months->guard($user, [$invoice->invoice_date->toDateString(), ...$this->datesFor($input, $invoice)], $input['reason'] ?? null);

            $old = $this->snapshot($invoice);
            $invoice = $this->write($invoice, $input);
            $this->syncLines($invoice, $input, $user);
            $this->assertAddsUp($invoice);
            $this->assertRepairVehicles($invoice);
            $invoice->load(['supplier', 'file', 'repair', 'expenses.vehicle', 'expenses.category', 'expenses.supplier', 'expenses.enteredBy', 'expenses.reviewedBy', 'expenses.secondReviewedBy']);
            $this->history->handle('invoice', (string) $invoice->ulid, 'updated', $old, $this->snapshot($invoice), $lock['reason']);
            $this->months->listChange($user, $lock['months'], 'invoice', (string) $invoice->ulid, 'updated', $lock['reason']);

            return [$invoice, $this->warnings($invoice)];
        });
    }

    public function cancel(Invoice $invoice, string $reason, User $user): Invoice
    {
        return DB::transaction(function () use ($invoice, $reason, $user): Invoice {
            $invoice = Invoice::query()->whereKey($invoice->id)->lockForUpdate()->firstOrFail();
            $invoice->load(['supplier', 'file', 'repair', 'expenses.vehicle', 'expenses.category', 'expenses.supplier', 'expenses.enteredBy', 'expenses.reviewedBy', 'expenses.secondReviewedBy']);
            $this->assertEditable($invoice, $user);
            $dates = [$invoice->invoice_date->toDateString()];
            foreach ($invoice->expenses as $expense) {
                $dates[] = $expense->expense_date->toDateString();
            }
            $lock = $this->months->guard($user, $dates, $reason);

            if ($invoice->isCancelled()) {
                throw new ConflictHttpException('This invoice is already cancelled.');
            }

            $old = $this->snapshot($invoice);
            $invoice->forceFill([
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();

            foreach ($invoice->expenses as $expense) {
                if (! $expense->isCancelled()) {
                    $this->expenses->cancel($expense, $reason, $user, false, true);
                }
            }

            $invoice->load(['supplier', 'file', 'repair', 'expenses.vehicle', 'expenses.category', 'expenses.supplier', 'expenses.enteredBy', 'expenses.reviewedBy', 'expenses.secondReviewedBy']);
            $this->history->handle('invoice', (string) $invoice->ulid, 'cancelled', $old, $this->snapshot($invoice), $reason);
            $this->months->listChange($user, $lock['months'], 'invoice', (string) $invoice->ulid, 'cancelled', $lock['reason']);

            return $invoice;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(Invoice $invoice): array
    {
        return [
            'supplier' => $invoice->supplier->ulid,
            'number' => $invoice->invoice_number,
            'date' => $invoice->invoice_date->toDateString(),
            'total' => $invoice->total_cents,
            'file' => $invoice->file->ulid,
            'repair' => $invoice->repair?->ulid,
            'cancelled' => $invoice->isCancelled(),
            'lines' => $invoice->expenses
                ->reject(fn (Expense $expense): bool => $expense->isCancelled())
                ->map(fn (Expense $expense): array => [
                    'id' => $expense->ulid,
                    'vehicle' => $expense->vehicle->ulid,
                    'category' => $expense->category->ulid,
                    'description' => $expense->description,
                    'amount' => $expense->amount_cents,
                ])->values()->all(),
        ];
    }

    /** @return list<string> */
    public function warnings(Invoice $invoice): array
    {
        $duplicate = Invoice::query()
            ->where('supplier_id', $invoice->supplier_id)
            ->where('invoice_number', $invoice->invoice_number)
            ->where('total_cents', $invoice->total_cents)
            ->whereKeyNot($invoice->id)
            ->whereNull('cancelled_at')
            ->exists();

        return $duplicate ? ['duplicate'] : [];
    }

    /**
     * @param  array{supplier: string, number: string, date: string, total: int, file: string}  $input
     */
    private function write(Invoice $invoice, array $input): Invoice
    {
        $supplier = $this->lookups->listItem($input['supplier'], ListName::Suppliers, 'supplier', $invoice->supplier_id);
        $file = $this->lookups->file($input['file']);

        $invoice->fill([
            'supplier_id' => $supplier->id,
            'invoice_number' => $input['number'],
            'invoice_date' => $input['date'],
            'total_cents' => $input['total'],
            'file_id' => $file->id,
        ])->save();

        return $invoice;
    }

    /**
     * @param  array{date: string, supplier: string, lines?: list<array{vehicle: string, category: string, description: string, amount: int}>, expenses?: list<string>, reason?: string|null}  $input
     */
    private function syncLines(Invoice $invoice, array $input, User $user): void
    {
        $lines = $input['lines'] ?? [];
        $expenseIds = $input['expenses'] ?? [];

        if ($lines === [] && $expenseIds === []) {
            throw ValidationException::withMessages([
                'lines' => ['Add at least one invoice line, or choose expenses that are missing an invoice.'],
            ]);
        }

        if ($lines !== [] && $expenseIds !== []) {
            throw ValidationException::withMessages([
                'lines' => ['Use invoice lines or existing expenses, not both.'],
            ]);
        }

        if ($expenseIds !== []) {
            $this->attachExpenses($invoice, $expenseIds, $input['supplier']);

            return;
        }

        $kept = [];
        foreach ($lines as $index => $line) {
            $expense = $invoice->expenses()->whereNull('cancelled_at')->orderBy('id')->skip($index)->first();
            $payload = [
                'date' => $input['date'],
                'vehicle' => $line['vehicle'],
                'category' => $line['category'],
                'description' => $line['description'],
                'amount' => $line['amount'],
                'supplier' => $input['supplier'],
                'invoice' => $invoice->ulid,
            ];

            if ($expense instanceof Expense) {
                $this->expenses->update($expense, $payload, $user, false, false, $input['reason'] ?? null, true);
                $kept[] = $expense->id;
            } else {
                $created = $this->expenses->create($payload, $user, false, false, $input['reason'] ?? null, true);
                $kept[] = $created->id;
            }
        }

        foreach ($invoice->expenses()->whereNull('cancelled_at')->whereNotIn('id', $kept)->get() as $extra) {
            $this->expenses->cancel($extra, 'Removed from the invoice', $user, false, true);
        }
    }

    /** @param  list<string>  $expenseIds */
    private function attachExpenses(Invoice $invoice, array $expenseIds, string $supplierUlid): void
    {
        $current = $invoice->expenses()->whereNull('cancelled_at')->pluck('ulid')->all();
        foreach ($current as $ulid) {
            if (! in_array($ulid, $expenseIds, true)) {
                throw ValidationException::withMessages([
                    'expenses' => ['Keep every expense already on this invoice, or correct the lines instead.'],
                ]);
            }
        }

        foreach ($expenseIds as $ulid) {
            $expense = Expense::query()->where('ulid', $ulid)->lockForUpdate()->first();
            if (! $expense instanceof Expense) {
                throw ValidationException::withMessages([
                    'expenses' => ['Choose an expense that exists.'],
                ]);
            }
            if ($expense->isCancelled()) {
                throw new ConflictHttpException('This expense is cancelled.');
            }
            if ($expense->invoice_id !== null && $expense->invoice_id !== $invoice->id) {
                throw ValidationException::withMessages([
                    'expenses' => ['That expense already has an invoice.'],
                ]);
            }
            $expense->load('supplier');
            if ($expense->supplier->ulid !== $supplierUlid) {
                throw ValidationException::withMessages([
                    'expenses' => ['Each expense must use the same supplier as the invoice.'],
                ]);
            }

            $expense->forceFill(['invoice_id' => $invoice->id])->save();
        }
    }

    /**
     * @param  array{repair?: string|null}  $input
     */
    private function attachRepair(Invoice $invoice, array $input): void
    {
        $ulid = trim((string) ($input['repair'] ?? ''));
        if ($ulid === '') {
            return;
        }

        $repair = Repair::query()->where('ulid', $ulid)->lockForUpdate()->first();
        if (! $repair instanceof Repair) {
            throw ValidationException::withMessages([
                'repair' => ['Choose a repair that exists.'],
            ]);
        }
        if (! $repair->isOpen()) {
            throw new ConflictHttpException('This repair is not open.');
        }

        $invoice->forceFill(['repair_id' => $repair->id])->save();
    }

    private function assertRepairVehicles(Invoice $invoice): void
    {
        if ($invoice->repair_id === null) {
            return;
        }

        $invoice->loadMissing(['repair', 'expenses.vehicle']);
        $vehicleId = $invoice->repair?->vehicle_id;
        foreach ($invoice->expenses as $expense) {
            if ($expense->isCancelled()) {
                continue;
            }
            if ($expense->vehicle_id !== $vehicleId) {
                throw ValidationException::withMessages([
                    'lines' => ['A garage bill uses the vehicle on the repair.'],
                ]);
            }
        }
    }

    private function assertAddsUp(Invoice $invoice): void
    {
        $sum = (int) $invoice->expenses()->whereNull('cancelled_at')->sum('amount_cents');
        if ($sum !== $invoice->total_cents) {
            throw ValidationException::withMessages([
                'total' => ['The invoice lines must add up to the total.'],
            ]);
        }
    }

    /**
     * @param  array{date: string, expenses?: list<string>}  $input
     * @return list<string>
     */
    private function datesFor(array $input, ?Invoice $invoice = null): array
    {
        $dates = [$input['date']];
        if ($invoice instanceof Invoice) {
            foreach ($invoice->expenses as $expense) {
                $dates[] = $expense->expense_date->toDateString();
            }
        }
        foreach ($input['expenses'] ?? [] as $ulid) {
            $expense = Expense::query()->where('ulid', $ulid)->first();
            if ($expense instanceof Expense) {
                $dates[] = $expense->expense_date->toDateString();
            }
        }

        return $dates;
    }

    private function assertEditable(Invoice $invoice, User $user): void
    {
        if ($invoice->isCancelled()) {
            throw new ConflictHttpException('This invoice is cancelled.');
        }

        if ($invoice->hasReviewedExpense() && ! ExpenseAccess::canManage($user)) {
            throw new ConflictHttpException('This invoice has been reviewed.');
        }
    }
}
