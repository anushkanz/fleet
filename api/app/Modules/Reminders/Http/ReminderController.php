<?php

namespace App\Modules\Reminders\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Reminders\Support\DailyReminderDigest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReminderController
{
    public function show(Request $request, DailyReminderDigest $digest): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::DocumentsManage->value), 403);

        $collected = $digest->collect();

        return response()->json([
            'reminders' => [
                'documents' => $collected['documents'],
                'licences' => $collected['licences'],
            ],
        ]);
    }
}
