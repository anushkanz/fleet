<?php

namespace App\Modules\Operations;

use App\Modules\Operations\Console\RecordSchedulerHeartbeatCommand;
use Illuminate\Support\ServiceProvider;

class OperationsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([RecordSchedulerHeartbeatCommand::class]);
        }
    }
}
