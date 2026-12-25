<?php

namespace App\Modules\Months\Actions;

use App\Models\User;
use App\Modules\Expenses\Models\Expense;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Months\Models\ClosedMonth;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class CloseMonth
{
    public function __construct(private readonly RecordHistory $history) {}

    public function handle(int $year, int $month, User $user): ClosedMonth
    {
        return DB::transaction(function () use ($year, $month, $user): ClosedMonth {
            $start = Carbon::create($year, $month, 1, 0, 0, 0, 'Asia/Colombo')->startOfDay();
            $end = $start->copy()->endOfMonth();

            $row = ClosedMonth::query()
                ->where('year', $year)
                ->where('month', $month)
                ->lockForUpdate()
                ->first();

            if ($row instanceof ClosedMonth && $row->isClosed()) {
                throw new ConflictHttpException('This month is already closed.');
            }

            $unreviewed = Expense::query()
                ->whereDate('expense_date', '>=', $start->toDateString())
                ->whereDate('expense_date', '<=', $end->toDateString())
                ->whereNull('cancelled_at')
                ->where(function ($query): void {
                    $query->whereNull('reviewed_at')
                        ->orWhere(function ($inner): void {
                            $inner->where('needs_second_review', true)->whereNull('second_reviewed_at');
                        });
                })
                ->exists();

            if ($unreviewed) {
                throw new ConflictHttpException('Every expense in this month must be reviewed.');
            }

            if ($row instanceof ClosedMonth) {
                $row->forceFill([
                    'closed_at' => now(),
                    'closed_by_user_id' => $user->id,
                    'reopened_at' => null,
                    'reopened_by_user_id' => null,
                ])->save();
            } else {
                $row = ClosedMonth::query()->create([
                    'year' => $year,
                    'month' => $month,
                    'closed_at' => now(),
                    'closed_by_user_id' => $user->id,
                ]);
            }

            $row->load(['closedBy', 'reopenedBy']);
            $this->history->handle('month', (string) $row->ulid, 'closed', null, $this->snapshot($row));

            return $row;
        });
    }

    /** @return array<string, mixed> */
    public function snapshot(ClosedMonth $month): array
    {
        return [
            'year' => $month->year,
            'month' => $month->month,
            'closed' => $month->isClosed(),
        ];
    }
}
