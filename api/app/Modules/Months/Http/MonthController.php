<?php

namespace App\Modules\Months\Http;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Months\Actions\CloseMonth;
use App\Modules\Months\Actions\ReopenMonth;
use App\Modules\Months\Models\ClosedMonth;
use App\Modules\Months\Models\MonthChange;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MonthController
{
    public function index(Request $request): JsonResponse
    {
        $this->authorizeRead($request);

        $months = ClosedMonth::query()
            ->with(['closedBy', 'reopenedBy'])
            ->orderByDesc('year')
            ->orderByDesc('month')
            ->get();

        return response()->json([
            'months' => $months->map(fn (ClosedMonth $month): array => $this->payload($month))->values(),
        ]);
    }

    public function close(Request $request, CloseMonth $action): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->can(StaffPermission::MonthsClose->value), 403);

        $validated = $request->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'month' => ['required', 'integer', 'min:1', 'max:12'],
        ]);

        return response()->json([
            'month' => $this->payload($action->handle((int) $validated['year'], (int) $validated['month'], $user)),
        ]);
    }

    public function reopen(Request $request, ClosedMonth $month, ReopenMonth $action): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User && $user->can(StaffPermission::MonthsClose->value), 403);

        return response()->json(['month' => $this->payload($action->handle($month, $user))]);
    }

    public function changes(Request $request): JsonResponse
    {
        $this->authorizeRead($request);

        $changes = MonthChange::query()
            ->with(['closedMonth', 'actor'])
            ->orderByDesc('id')
            ->get();

        return response()->json([
            'changes' => $changes->map(fn (MonthChange $change): array => [
                'id' => $change->ulid,
                'year' => $change->closedMonth->year,
                'month' => $change->closedMonth->month,
                'record_type' => $change->record_type,
                'record_id' => $change->record_id,
                'action' => $change->action,
                'reason' => $change->reason,
                'who' => [
                    'id' => (string) $change->actor->ulid,
                    'name' => (string) $change->actor->name,
                ],
                'when' => $change->created_at->toIso8601String(),
            ])->values(),
        ]);
    }

    private function authorizeRead(Request $request): void
    {
        $user = $request->user();

        abort_unless(
            $user?->can(StaffPermission::MonthsClose->value) || $user?->can(StaffPermission::HistoryView->value),
            403,
        );
    }

    /** @return array<string, mixed> */
    private function payload(ClosedMonth $month): array
    {
        return [
            'id' => $month->ulid,
            'year' => $month->year,
            'month' => $month->month,
            'closed' => $month->isClosed(),
            'closed_at' => $month->closed_at->toIso8601String(),
            'closed_by' => [
                'id' => (string) $month->closedBy->ulid,
                'name' => (string) $month->closedBy->name,
            ],
            'reopened_at' => $month->reopened_at?->toIso8601String(),
            'reopened_by' => $month->reopenedBy === null ? null : [
                'id' => (string) $month->reopenedBy->ulid,
                'name' => (string) $month->reopenedBy->name,
            ],
        ];
    }
}
