<?php

namespace App\Modules\History\Actions;

use App\Models\User;
use App\Modules\History\Models\HistoryEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Context;

class RecordHistory
{
    /**
     * @param  array<string, mixed>|null  $old
     * @param  array<string, mixed>|null  $new
     */
    public function handle(
        string $recordType,
        string $recordId,
        string $action,
        ?array $old = null,
        ?array $new = null,
        ?string $reason = null,
        ?User $actor = null,
    ): HistoryEntry {
        $actor ??= Auth::user() instanceof User ? Auth::user() : null;

        return HistoryEntry::query()->create([
            'actor_id' => $actor?->id,
            'record_type' => $recordType,
            'record_id' => $recordId,
            'action' => $action,
            'old_values' => $old,
            'new_values' => $new,
            'reason' => $reason,
            'request_id' => Context::get('request_id'),
        ]);
    }
}
