<?php

namespace App\Modules\Reminders\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Reminders\Support\DailyReminderDigest;
use App\Modules\Services\Support\ServiceAccess;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReminderController
{
    public function show(Request $request, DailyReminderDigest $digest): JsonResponse
    {
        $user = $request->user();
        $canDocuments = (bool) $user?->can(StaffPermission::DocumentsManage->value);
        $canServices = ServiceAccess::canEnter($user);
        abort_unless($canDocuments || $canServices, 403);

        $collected = $digest->collect();

        return response()->json([
            'reminders' => [
                'documents' => $canDocuments ? $collected['documents'] : [],
                'licences' => $canDocuments ? $collected['licences'] : [],
                'services' => $canServices ? $collected['services'] : [],
            ],
        ]);
    }
}
