<?php

namespace App\Modules\Expenses\Actions;

use App\Models\User;
use App\Modules\Expenses\Models\Expense;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReviewExpense
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly SaveExpense $saveExpense,
    ) {}

    public function handle(Expense $expense): Expense
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 401);

        return DB::transaction(function () use ($expense, $user): Expense {
            $expense = Expense::query()->whereKey($expense->id)->lockForUpdate()->firstOrFail();
            $expense->load(['vehicle', 'category', 'supplier', 'invoice.file', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);

            if ($expense->isCancelled()) {
                throw new ConflictHttpException('This expense is cancelled.');
            }

            if ($expense->needsReview()) {
                $old = $this->saveExpense->snapshot($expense);
                $expense->forceFill([
                    'reviewed_at' => now(),
                    'reviewed_by_user_id' => $user->id,
                ])->save();
                $expense->load(['vehicle', 'category', 'supplier', 'invoice.file', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);
                $this->history->handle('expense', (string) $expense->ulid, 'reviewed', $old, $this->saveExpense->snapshot($expense));

                return $expense;
            }

            if ($expense->needsSecondReview()) {
                $old = $this->saveExpense->snapshot($expense);
                $expense->forceFill([
                    'second_reviewed_at' => now(),
                    'second_reviewed_by_user_id' => $user->id,
                ])->save();
                $expense->load(['vehicle', 'category', 'supplier', 'invoice.file', 'enteredBy', 'reviewedBy', 'secondReviewedBy']);
                $this->history->handle('expense', (string) $expense->ulid, 'second_reviewed', $old, $this->saveExpense->snapshot($expense));

                return $expense;
            }

            throw new ConflictHttpException('This expense is already reviewed.');
        });
    }
}
