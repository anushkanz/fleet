<?php

namespace App\Modules\Reminders\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Parts\Support\PartAccess;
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
        $canParts = PartAccess::canEnter($user);
        abort_unless($canDocuments || $canServices || $canParts, 403);

        $collected = $digest->collect();

        return response()->json([
            'reminders' => [
                'documents' => $canDocuments ? $collected['documents'] : [],
                'licences' => $canDocuments ? $collected['licences'] : [],
                'services' => $canServices ? $collected['services'] : [],
                'parts' => $canParts ? $collected['parts'] : [],
            ],
        ]);
    }
}
