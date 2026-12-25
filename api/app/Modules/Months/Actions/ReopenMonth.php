<?php

namespace App\Modules\Months\Actions;

use App\Models\User;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Months\Models\ClosedMonth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReopenMonth
{
    public function __construct(
        private readonly RecordHistory $history,
        private readonly CloseMonth $closeMonth,
    ) {}

    public function handle(ClosedMonth $month, User $user): ClosedMonth
    {
        return DB::transaction(function () use ($month, $user): ClosedMonth {
            $month = ClosedMonth::query()->whereKey($month->id)->lockForUpdate()->firstOrFail();
            $month->load(['closedBy', 'reopenedBy']);

            if (! $month->isClosed()) {
                throw new ConflictHttpException('This month is already open.');
            }

            $old = $this->closeMonth->snapshot($month);
            $month->forceFill([
                'reopened_at' => now(),
                'reopened_by_user_id' => $user->id,
            ])->save();
            $month->load(['closedBy', 'reopenedBy']);
            $this->history->handle('month', (string) $month->ulid, 'reopened', $old, $this->closeMonth->snapshot($month));

            return $month;
        });
    }
}
