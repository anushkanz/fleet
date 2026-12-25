<?php

namespace App\Modules\Expenses\Http;

use App\Models\User;
use App\Modules\Expenses\Actions\SaveInvoice;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Expenses\Models\Invoice;
use App\Modules\Expenses\Support\ExpenseAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InvoiceController
{
    public function index(Request $request, SaveInvoice $action): JsonResponse
    {
        abort_unless(ExpenseAccess::canViewInvoices($request->user()), 403);

        $invoices = Invoice::query()
            ->with(['supplier', 'file', 'repair', 'expenses.vehicle', 'expenses.category', 'expenses.supplier', 'expenses.enteredBy', 'expenses.reviewedBy', 'expenses.secondReviewedBy'])
            ->orderBy('invoice_date')
            ->orderBy('id');

        if ($request->boolean('same_person')) {
            $invoices->whereHas('expenses', function ($query): void {
                $query->whereNull('cancelled_at')
                    ->whereNotNull('entered_by_user_id')
                    ->where(function ($inner): void {
                        $inner->whereColumn('entered_by_user_id', 'reviewed_by_user_id')
                            ->orWhereColumn('entered_by_user_id', 'second_reviewed_by_user_id');
                    });
            });
        }

        return response()->json([
            'invoices' => $invoices->get()->map(fn (Invoice $invoice): array => $this->payload($invoice, $action))->values(),
        ]);
    }

    public function show(Request $request, Invoice $invoice, SaveInvoice $action): JsonResponse
    {
        abort_unless(ExpenseAccess::canViewInvoices($request->user()), 403);
        $invoice->load(['supplier', 'file', 'repair', 'expenses.vehicle', 'expenses.category', 'expenses.supplier', 'expenses.enteredBy', 'expenses.reviewedBy', 'expenses.secondReviewedBy']);

        return response()->json(['invoice' => $this->payload($invoice, $action)]);
    }

    public function store(Request $request, SaveInvoice $action): JsonResponse
    {
        abort_unless(ExpenseAccess::canEnter($request->user()), 403);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        [$invoice, $warnings] = $action->create($this->validated($request), $user);

        return response()->json(['invoice' => $this->payload($invoice, $action), 'warnings' => $warnings], 201);
    }

    public function update(Request $request, Invoice $invoice, SaveInvoice $action): JsonResponse
    {
        abort_unless(ExpenseAccess::canEnter($request->user()), 403);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        [$invoice, $warnings] = $action->update($invoice, $this->validated($request), $user);

        return response()->json(['invoice' => $this->payload($invoice, $action), 'warnings' => $warnings]);
    }

    public function cancel(Request $request, Invoice $invoice, SaveInvoice $action): JsonResponse
    {
        abort_unless(ExpenseAccess::canEnter($request->user()), 403);
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        return response()->json(['invoice' => $this->payload($action->cancel($invoice, $validated['reason'], $user), $action)]);
    }

    /**
     * @return array{supplier: string, number: string, date: string, total: int, file: string, lines?: list<array{vehicle: string, category: string, description: string, amount: int}>, expenses?: list<string>, repair?: string|null}
     */
    private function validated(Request $request): array
    {
        /** @var array{supplier: string, number: string, date: string, total: int, file: string, lines?: list<array{vehicle: string, category: string, description: string, amount: int}>, expenses?: list<string>, repair?: string|null} $validated */
        $validated = $request->validate([
            'supplier' => ['required', 'string'],
            'number' => ['required', 'string', 'max:255'],
            'date' => ['required', 'date_format:Y-m-d'],
            'total' => ['required', 'integer', 'min:1'],
            'file' => ['required', 'string'],
            'lines' => ['sometimes', 'array'],
            'lines.*.vehicle' => ['required_with:lines', 'string'],
            'lines.*.category' => ['required_with:lines', 'string'],
            'lines.*.description' => ['required_with:lines', 'string', 'max:255'],
            'lines.*.amount' => ['required_with:lines', 'integer', 'min:1'],
            'expenses' => ['sometimes', 'array'],
            'expenses.*' => ['string'],
            'repair' => ['sometimes', 'nullable', 'string'],
            'reason' => ['sometimes', 'nullable', 'string', 'max:255'],
        ]);

        $validated['total'] = (int) $validated['total'];
        if (isset($validated['lines'])) {
            $validated['lines'] = array_map(function (array $line): array {
                $line['amount'] = (int) $line['amount'];

                return $line;
            }, $validated['lines']);
        }

        return $validated;
    }

    /** @return array<string, mixed> */
    private function payload(Invoice $invoice, SaveInvoice $action): array
    {
        return [
            'id' => $invoice->ulid,
            'supplier' => [
                'id' => $invoice->supplier->ulid,
                'name' => $invoice->supplier->name,
            ],
            'number' => $invoice->invoice_number,
            'date' => $invoice->invoice_date->toDateString(),
            'total' => $invoice->total_cents,
            'file' => [
                'id' => $invoice->file->ulid,
                'original_name' => $invoice->file->original_name,
            ],
            'repair' => $invoice->repair === null ? null : [
                'id' => $invoice->repair->ulid,
            ],
            'lines' => $invoice->expenses
                ->reject(fn (Expense $expense): bool => $expense->isCancelled())
                ->map(fn (Expense $expense): array => [
                    'id' => $expense->ulid,
                    'vehicle' => [
                        'id' => $expense->vehicle->ulid,
                        'registration_number' => $expense->vehicle->registration_number,
                    ],
                    'category' => [
                        'id' => $expense->category->ulid,
                        'name' => $expense->category->name,
                    ],
                    'description' => $expense->description,
                    'amount' => $expense->amount_cents,
                    'reviewed' => $expense->isReviewed(),
                    'needs_review' => $expense->needsReview(),
                    'needs_second_review' => $expense->needsSecondReview(),
                    'same_person' => $expense->samePersonEnteredAndReviewed(),
                ])->values(),
            'warnings' => $action->warnings($invoice),
            'cancelled' => $invoice->isCancelled(),
            'cancellation_reason' => $invoice->cancellation_reason,
            'reviewed' => $invoice->isReviewed(),
            'same_person' => $invoice->expenses
                ->reject(fn (Expense $expense): bool => $expense->isCancelled())
                ->contains(fn (Expense $expense): bool => $expense->samePersonEnteredAndReviewed()),
        ];
    }
}
