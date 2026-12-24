<?php

namespace App\Modules\Expenses\Http;

use App\Models\User;
use App\Modules\Expenses\Actions\SaveExpense;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Support\ExpenseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ExpenseController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless(ExpenseAccess::canEnter($request->user()), 403);

        $expenses = Expense::query()
            ->with(['vehicle', 'category', 'supplier', 'invoice'])
            ->orderBy('expense_date')
            ->orderBy('id')
            ->get();

        return response()->json([
            'expenses' => $expenses->map(fn (Expense $expense): array => $this->payload($expense))->values(),
        ]);
    }

    public function show(Request $request, Expense $expense): JsonResponse
    {
        abort_unless(ExpenseAccess::canEnter($request->user()), 403);
        $expense->load(['vehicle', 'category', 'supplier', 'invoice']);

        return response()->json(['expense' => $this->payload($expense)]);
    }

    public function store(Request $request, SaveExpense $action): JsonResponse
    {
        abort_unless(ExpenseAccess::canEnter($request->user()), 403);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json(['expense' => $this->payload($action->create($this->validated($request), $user))], 201);
    }

    public function update(Request $request, Expense $expense, SaveExpense $action): JsonResponse
    {
        abort_unless(ExpenseAccess::canEnter($request->user()), 403);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return response()->json(['expense' => $this->payload($action->update($expense, $this->validated($request), $user))]);
    }

    public function cancel(Request $request, Expense $expense, SaveExpense $action): JsonResponse
    {
        abort_unless(ExpenseAccess::canEnter($request->user()), 403);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['expense' => $this->payload($action->cancel($expense, $validated['reason'], $user))]);
    }

    /**
     * @return array{date: string, vehicle: string, category: string, description: string, amount: int, supplier: string, invoice?: string|null}
     */
    private function validated(Request $request): array
    {
        /** @var array{date: string, vehicle: string, category: string, description: string, amount: int, supplier: string, invoice?: string|null} $validated */
        $validated = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'vehicle' => ['required', 'string'],
            'category' => ['required', 'string'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'integer', 'min:1'],
            'supplier' => ['required', 'string'],
            'invoice' => ['sometimes', 'nullable', 'string'],
        ]);

        $validated['amount'] = (int) $validated['amount'];

        return $validated;
    }

    /** @return array<string, mixed> */
    private function payload(Expense $expense): array
    {
        return [
            'id' => $expense->ulid,
            'date' => $expense->expense_date->toDateString(),
            'vehicle' => [
                'id' => $expense->vehicle->ulid,
                'registration_number' => $expense->vehicle->registration_number,
            ],
            'category' => [
                'id' => $expense->category->ulid,
                'name' => $expense->category->name,
            ],
            'supplier' => [
                'id' => $expense->supplier->ulid,
                'name' => $expense->supplier->name,
            ],
            'description' => $expense->description,
            'amount' => $expense->amount_cents,
            'invoice' => $expense->invoice === null ? null : [
                'id' => $expense->invoice->ulid,
                'number' => $expense->invoice->invoice_number,
            ],
            'invoice_missing' => $expense->invoiceMissing(),
            'cancelled' => $expense->isCancelled(),
            'cancellation_reason' => $expense->cancellation_reason,
            'reviewed' => $expense->isReviewed(),
        ];
    }
}
