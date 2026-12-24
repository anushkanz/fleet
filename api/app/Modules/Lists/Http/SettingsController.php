<?php

namespace App\Modules\Lists\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Lists\Actions\UpdateSettings;
use App\Modules\Lists\Models\Setting;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SettingsController
{
    public function show(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::SettingsManage->value), 403);

        return response()->json(['settings' => $this->payload(Setting::current())]);
    }

    public function update(Request $request, UpdateSettings $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::SettingsManage->value), 403);

        $validated = $request->validate([
            'reminder_days' => ['present', 'array'],
            'reminder_days.*' => ['integer', 'min:1', 'max:365', 'distinct'],
            'daily_email_time' => ['nullable', 'date_format:H:i'],
            'second_review' => ['required', 'boolean'],
        ]);

        $days = array_map(intval(...), $validated['reminder_days']);

        return response()->json([
            'settings' => $this->payload($action->handle(
                $days,
                $validated['daily_email_time'] ?? null,
                (bool) $validated['second_review'],
            )),
        ]);
    }

    /** @return array<string, mixed> */
    private function payload(Setting $setting): array
    {
        return [
            'reminder_days' => $setting->reminder_days,
            'daily_email_time' => $setting->daily_email_time,
            'second_review' => $setting->second_review,
        ];
    }
}
