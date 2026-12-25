<?php

namespace App\Modules\Fuel\Actions;

use App\Models\User;
use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Fuel\Enums\FuelMethod;
use App\Modules\Fuel\Models\FuelRecord;
use App\Modules\Fuel\Support\FuelLitres;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Actions\CreateListItem;
use App\Modules\Lists\Enums\ListName;
use App\Modules\Lists\Models\ListItem;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class LinkFuelExpense
{
    public function __construct(
        private readonly SaveExpense $expenses,
        private readonly CreateListItem $lists,
        private readonly RecordHistory $history,
    ) {}

    /**
     * @param  array{supplier?: string|null, supplier_name?: string|null}  $input
     */
    public function supplier(array $input, ?int $keepId = null): ListItem
    {
        $ulid = trim((string) ($input['supplier'] ?? ''));
        $name = trim((string) ($input['supplier_name'] ?? ''));

        if ($ulid !== '') {
            $item = ListItem::query()->where('ulid', $ulid)->first();
            if (! $item instanceof ListItem || $item->list !== ListName::Suppliers) {
                throw ValidationException::withMessages([
                    'supplier' => ['Choose a supplier from the list.'],
                ]);
            }
            if (! $item->active && $item->id !== $keepId) {
                throw ValidationException::withMessages([
                    'supplier' => ['That supplier is switched off.'],
                ]);
            }

            return $item;
        }

        if ($name === '') {
            throw ValidationException::withMessages([
                'supplier' => ['Choose a supplier, or add a supplier name.'],
            ]);
        }

        $existing = ListItem::query()
            ->where('list', ListName::Suppliers)
            ->where('name', $name)
            ->first();
        if ($existing instanceof ListItem) {
            if (! $existing->active && $existing->id !== $keepId) {
                throw ValidationException::withMessages([
                    'supplier_name' => ['That supplier is switched off.'],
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
            ->where('name', 'Fuel')
            ->first();
        if ($existing instanceof ListItem) {
            return $existing;
        }

        return $this->lists->handle(ListName::ExpenseCategories, 'Fuel');
    }

    public function created(FuelRecord $record, ?string $reason = null): Expense
    {
        $record->load(['vehicle', 'supplier']);
        $expense = $this->expenses->create($this->expenseInput($record), $this->user(), true, true, $reason, true);
        $expense->forceFill(['fuel_record_id' => $record->id])->save();

        return $expense;
    }

    public function updated(FuelRecord $record, ?string $reason = null): void
    {
        $expense = Expense::query()->where('fuel_record_id', $record->id)->first();
        if (! $expense instanceof Expense || $expense->isCancelled() || $expense->isReviewed()) {
            return;
        }

        $record->load(['vehicle', 'supplier']);
        $this->expenses->update($expense, $this->expenseInput($record), $this->user(), true, true, $reason, true);
    }

    public function cancelled(FuelRecord $record, string $reason): void
    {
        $expense = Expense::query()->where('fuel_record_id', $record->id)->first();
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

    private function user(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }

    /** @return array{date: string, vehicle: string, category: string, description: string, amount: int, supplier: string} */
    private function expenseInput(FuelRecord $record): array
    {
        $method = match ($record->method) {
            FuelMethod::Card => 'Card',
            FuelMethod::Coupon => 'Coupon',
            FuelMethod::Cash => 'Cash',
        };

        return [
            'date' => $record->fuel_date->toDateString(),
            'vehicle' => (string) $record->vehicle->ulid,
            'category' => (string) $this->category()->ulid,
            'description' => $method.' '.FuelLitres::format($record->litres_hundredths).' L',
            'amount' => $record->cost_cents,
            'supplier' => (string) $record->supplier?->ulid,
        ];
    }
}
