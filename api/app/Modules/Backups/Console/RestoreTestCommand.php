<?php

namespace App\Modules\Backups\Console;

use App\Modules\Backups\Actions\RunRestoreTest;
use Illuminate\Console\Command;
use Throwable;

class RestoreTestCommand extends Command
{
    protected $signature = 'fleet:backup-restore-test';

    protected $description = 'Back up, restore into a scratch database, and log the result';

    public function handle(RunRestoreTest $action): int
    {
        try {
            $detail = $action->handle();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('Restore test '.$detail);

        return self::SUCCESS;
    }
}
