<?php

namespace App\Modules\Reports;

use App\Modules\Reports\Console\PurgeReportExportsCommand;
use Illuminate\Support\ServiceProvider;

class ReportsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                PurgeReportExportsCommand::class,
            ]);
        }
    }
}
