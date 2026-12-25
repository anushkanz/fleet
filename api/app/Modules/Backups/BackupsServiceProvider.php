<?php

namespace App\Modules\Backups;

use App\Modules\Backups\Console\CreateBackupCommand;
use App\Modules\Backups\Console\RestoreBackupCommand;
use App\Modules\Backups\Console\RestoreTestCommand;
use Illuminate\Support\ServiceProvider;

class BackupsServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($this->app->runningInConsole()) {
            $this->commands([
                CreateBackupCommand::class,
                RestoreBackupCommand::class,
                RestoreTestCommand::class,
            ]);
        }
    }
}
