<?php

namespace App\Modules\Vehicles\Support;

use Illuminate\Support\Carbon;

class DocumentExpiry
{
    public static function status(string $expiresOn): string
    {
        $today = Carbon::now(config('app.business_timezone'))->toDateString();

        if ($expiresOn < $today) {
            return 'expired';
        }

        $days = (int) Carbon::parse($today)->diffInDays(Carbon::parse($expiresOn), false);

        if ($days <= 7) {
            return 'expiring_7';
        }

        if ($days <= 14) {
            return 'expiring_14';
        }

        if ($days <= 30) {
            return 'expiring_30';
        }

        return 'ok';
    }
}
