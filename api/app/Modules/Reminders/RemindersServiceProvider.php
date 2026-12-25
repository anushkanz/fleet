<?php

namespace App\Modules\Reminders;

use App\Modules\Reminders\Console\SendDailyEmailCommand;
use Illuminate\Support\ServiceProvider;

class RemindersServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([SendDailyEmailCommand::class]);
        }
    }
}
