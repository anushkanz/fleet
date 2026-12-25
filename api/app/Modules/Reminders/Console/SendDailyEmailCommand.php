<?php

namespace App\Modules\Reminders\Console;

use App\Modules\Reminders\Actions\SendDailyEmail;
use Illuminate\Console\Command;

class SendDailyEmailCommand extends Command
{
    protected $signature = 'fleet:send-daily-email';

    protected $description = 'Send the daily reminders email at the set Asia/Colombo time';

    public function handle(SendDailyEmail $action): int
    {
        $action->handle();

        $this->info('Daily email check finished.');

        return self::SUCCESS;
    }
}
