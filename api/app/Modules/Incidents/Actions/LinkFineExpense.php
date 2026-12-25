<?php

namespace App\Modules\Incidents\Actions;

use App\Models\User;
use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Models\Expense;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Incidents\Enums\FineIssuedBy;
use App\Modules\Incidents\Models\Incident;
use App\Modules\Incidents\Models\IncidentFine;
use App\Modules\Lists\Actions\CreateListItem;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class LinkFineExpense
{
    public function __construct(
        private readonly SaveExpense $expenses,
        private readonly CreateListItem $lists,
        private readonly RecordHistory $history,
    ) {}

    /**
     * @param  array{issued_by: string, supplier?: string|null, supplier_name?: string|null}  $input
     */
    public function supplier(array $input, ?int $keepId = null): ListItem
    {
        $issuedBy = FineIssuedBy::from($input['issued_by']);
        if ($issuedBy === FineIssuedBy::Police) {
            return $this->namedSupplier('Police');
        }
        if ($issuedBy === FineIssuedBy::Court) {
            return $this->namedSupplier('Court');
        }

        $ulid = trim((string) ($input['supplier'] ?? ''));
        $name = trim((string) ($input['supplier_name'] ?? ''));

        if ($ulid !== '') {
            $item = ListItem::query()->where('ulid', $ulid)->first();
            if (! $item instanceof ListItem || $item->list !== ListName::Suppliers) {
                throw ValidationException::withMessages([
                    'fine.supplier' => ['Choose a supplier from the list.'],
                ]);
            }
            if (! $item->active && $item->id !== $keepId) {
                throw ValidationException::withMessages([
                    'fine.supplier' => ['That supplier is switched off.'],
                ]);
            }

            return $item;
        }

        if ($name === '') {
            throw ValidationException::withMessages([
                'fine.supplier' => ['Choose a supplier, or add a supplier name.'],
            ]);
        }

        $existing = ListItem::query()
            ->where('list', ListName::Suppliers)
            ->where('name', $name)
            ->first();
        if ($existing instanceof ListItem) {
            if (! $existing->active && $existing->id !== $keepId) {
                throw ValidationException::withMessages([
                    'fine.supplier_name' => ['That supplier is switched off.'],
                ]);
            }

            return $existing;
        }

        return $this->lists->handle(ListName::Suppliers, $name);
    }

    public function category(): ListItem
    {
        $existing = ListItem::query()
            ->where('list', ListName::ExpenseCategories)
            ->where('name', 'Fine')
            ->first();
        if ($existing instanceof ListItem) {
            return $existing;
        }

        return $this->lists->handle(ListName::ExpenseCategories, 'Fine');
    }

    public function created(Incident $incident, IncidentFine $fine, ?string $reason = null): Expense
    {
        $incident->load(['vehicle']);
        $fine->load(['supplier']);
        $expense = $this->expenses->create($this->expenseInput($incident, $fine, 0), $this->user(), true, true, $reason, true);
        $expense->forceFill(['incident_fine_id' => $fine->id])->save();

        return $expense;
    }

    public function paid(IncidentFine $fine, ?string $reason = null): void
    {
        $this->setAmount($fine, $fine->amount_cents, $reason);
    }

    public function closedWithoutPayment(IncidentFine $fine, ?string $reason = null): void
    {
        $expense = Expense::query()->where('incident_fine_id', $fine->id)->first();
        if (! $expense instanceof Expense || $expense->isCancelled()) {
            return;
        }

        $this->setAmount($fine, $expense->amount_cents, $reason);
    }

    public function cancelled(IncidentFine $fine, string $reason): void
    {
        $expense = Expense::query()->where('incident_fine_id', $fine->id)->first();
        if (! $expense instanceof Expense || $expense->isCancelled()) {
            return;
        }

        $expense->load(['vehicle', 'category', 'supplier', 'invoice']);
        if ($expense->invoice_id !== null) {
            throw new ConflictHttpException('Cancel the invoice to cancel an expense that belongs to it.');
        }

        $old = $this->expenses->snapshot($expense);
        $expense->forceFill([
            'cancelled_at' => now(),
            'cancellation_reason' => $reason,
        ])->save();
        $expense->load(['vehicle', 'category', 'supplier', 'invoice']);
        $this->history->handle('expense', (string) $expense->ulid, 'cancelled', $old, $this->expenses->snapshot($expense), $reason);
    }

    private function setAmount(IncidentFine $fine, int $amount, ?string $reason): void
    {
        $expense = Expense::query()->where('incident_fine_id', $fine->id)->first();
        if (! $expense instanceof Expense || $expense->isCancelled()) {
            return;
        }

        $expense->load(['vehicle', 'category', 'supplier', 'invoice', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);
        $old = $this->expenses->snapshot($expense);
        $expense->forceFill(['amount_cents' => $amount])->save();
        $expense->load(['vehicle', 'category', 'supplier', 'invoice', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);
        $this->history->handle('expense', (string) $expense->ulid, 'updated', $old, $this->expenses->snapshot($expense), $reason);
    }

    private function namedSupplier(string $name): ListItem
    {
        $existing = ListItem::query()
            ->where('list', ListName::Suppliers)
            ->where('name', $name)
            ->first();
        if ($existing instanceof ListItem) {
            return $existing;
        }

        return $this->lists->handle(ListName::Suppliers, $name);
    }

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    /** @return array{date: string, vehicle: string, category: string, description: string, amount: int, supplier: string} */
    private function expenseInput(Incident $incident, IncidentFine $fine, int $amount): array
    {
        return [
            'date' => $incident->incident_date->toDateString(),
            'vehicle' => (string) $incident->vehicle->ulid,
            'category' => (string) $this->category()->ulid,
            'description' => 'Fine',
            'amount' => $amount,
            'supplier' => (string) $fine->supplier->ulid,
        ];
    }
}
