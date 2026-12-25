<?php

namespace App\Modules\Reminders\Actions;

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\Lists\Models\Setting;
use App\Modules\Reminders\Jobs\SendDailyEmailJob;
use App\Modules\Reminders\Models\DailyEmail;
use App\Modules\Reminders\Support\DailyReminderDigest;
use Illuminate\Support\Carbon;

class SendDailyEmail
{
    public function __construct(private DailyReminderDigest $digest) {}

    public function handle(): void
    {
        $time = Setting::current()->daily_email_time;

        if ($time === null || $time === '') {
            return;
        }

        $now = Carbon::now(config('app.business_timezone'));

        if ($now->format('H:i') !== $time) {
            return;
        }

        $sentOn = $now->toDateString();
        $digest = $this->digest->collect();

        $managers = User::query()
            ->role(StaffRole::TransportManager->value)
            ->whereNull('deactivated_at')
            ->orderBy('id')
            ->get();

        foreach ($managers as $manager) {
            $alreadySent = DailyEmail::query()
                ->where('user_id', $manager->id)
                ->whereDate('sent_on', $sentOn)
                ->exists();

            if ($alreadySent) {
                continue;
            }

            SendDailyEmailJob::dispatch($manager->id, $sentOn, $digest);
        }
    }
}
