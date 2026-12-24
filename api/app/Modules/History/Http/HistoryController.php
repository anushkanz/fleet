<?php

namespace App\Modules\History\Http;

use App\Models\User;
use App\Modules\Access\Enums\StaffPermission;
use App\Modules\History\Models\HistoryEntry;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class HistoryController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::HistoryView->value), 403);

        $validated = $request->validate([
            'record_type' => ['nullable', 'string'],
            'record_id' => ['nullable', 'string'],
            'user' => ['nullable', 'string'],
            'date' => ['nullable', 'date'],
        ]);

        $query = HistoryEntry::query()->with('actor')->latest('id');

        if (! empty($validated['record_type'])) {
            $query->where('record_type', $validated['record_type']);
        }

        if (! empty($validated['record_id'])) {
            $query->where('record_id', $validated['record_id']);
        }

        if (! empty($validated['user'])) {
            $actor = User::query()->where('ulid', $validated['user'])->first();
            $query->where('actor_id', $actor instanceof User ? $actor->id : 0);
        }

        if (! empty($validated['date'])) {
            $day = Carbon::parse($validated['date'], config('app.business_timezone'))->startOfDay();
            $query->whereBetween('created_at', [$day->copy()->utc(), $day->copy()->endOfDay()->utc()]);
        }

        return response()->json([
            'history' => $query->limit(100)->get()->map(fn (HistoryEntry $entry) => [
                'id' => $entry->ulid,
                'who' => $entry->actor?->ulid,
                'when' => $entry->created_at->toIso8601String(),
                'record_type' => $entry->record_type,
                'record_id' => $entry->record_id,
                'action' => $entry->action,
                'old_value' => $entry->old_values,
                'new_value' => $entry->new_values,
                'reason' => $entry->reason,
                'request_id' => $entry->request_id,
            ]),
        ]);
    }
}
