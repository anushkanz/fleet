<?php

namespace App\Modules\Backups\Console;

use App\Modules\Backups\Actions\CreateBackup;
use Illuminate\Console\Command;
use Throwable;

class CreateBackupCommand extends Command
{
    protected $signature = 'fleet:backup';

    protected $description = 'Write an encrypted backup of the database and uploaded files';

    public function handle(CreateBackup $action): int
    {
        try {
            $name = $action->handle();
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->info('Backup saved as '.$name.'.');

        return self::SUCCESS;
    }
}
