<?php

namespace App\Modules\Operations\Console;

use App\Modules\Operations\Support\SchedulerHeartbeat;
use Illuminate\Console\Command;

class RecordSchedulerHeartbeatCommand extends Command
{
    protected $signature = 'fleet:scheduler-heartbeat';

    protected $description = 'Record that the scheduler is running';

    public function handle(SchedulerHeartbeat $heartbeat): int
    {
        $heartbeat->record();

        $this->info('Scheduler heartbeat recorded.');

        return self::SUCCESS;
    }
}
