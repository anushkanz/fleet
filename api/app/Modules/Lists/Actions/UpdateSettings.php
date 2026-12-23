<?php

namespace App\Modules\Lists\Actions;

use App\Modules\History\Actions\RecordHistory;
use App\Modules\Lists\Models\Setting;
use Illuminate\Support\Facades\DB;

class UpdateSettings
{
    public function __construct(private readonly RecordHistory $history) {}

    /**
     * @param  list<int>  $reminderDays
     */
    public function handle(array $reminderDays, ?string $dailyEmailTime, bool $secondReview): Setting
    {
        return DB::transaction(function () use ($reminderDays, $dailyEmailTime, $secondReview): Setting {
            $setting = Setting::current();
            $setting = Setting::query()->whereKey($setting->id)->lockForUpdate()->firstOrFail();
            $old = [
                'reminder_days' => $setting->reminder_days,
                'daily_email_time' => $setting->daily_email_time,
                'second_review' => $setting->second_review,
            ];

            $setting->fill([
                'reminder_days' => $reminderDays,
                'daily_email_time' => $dailyEmailTime,
                'second_review' => $secondReview,
            ])->save();

            $this->history->handle('settings', 'settings', 'updated', $old, [
                'reminder_days' => $setting->reminder_days,
                'daily_email_time' => $setting->daily_email_time,
                'second_review' => $setting->second_review,
            ]);

            return $setting;
        });
    }
}
