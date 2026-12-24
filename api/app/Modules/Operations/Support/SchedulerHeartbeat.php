<?php

namespace App\Modules\Operations\Support;

use Illuminate\Support\Facades\Cache;

/** The scheduler writes a timestamp. The health check fails when it is missing or too old. */
class SchedulerHeartbeat
{
    public const KEY = 'operations.scheduler.heartbeat';

    public const MAX_AGE_SECONDS = 180;

    public function record(): void
    {
        Cache::put(self::KEY, now()->getTimestamp(), now()->addSeconds(self::MAX_AGE_SECONDS * 2));
    }

    public function isFresh(): bool
    {
        $recordedAt = Cache::get(self::KEY);

        if (! is_numeric($recordedAt)) {
            return false;
        }

        return now()->getTimestamp() - (int) $recordedAt <= self::MAX_AGE_SECONDS;
    }
}
