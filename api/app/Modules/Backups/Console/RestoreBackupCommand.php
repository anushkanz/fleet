<?php

namespace App\Modules\Backups\Console;

use App\Modules\Backups\Actions\RestoreBackup;
use Illuminate\Console\Command;
use Throwable;

class RestoreBackupCommand extends Command
{
    protected $signature = 'fleet:restore {archive : Backup file name or path} {--confirm : Required. A restore replaces the database and uploaded files} {--database=} {--files-path=}';

    protected $description = 'Restore an encrypted backup. A system administrator runs this.';

    public function handle(RestoreBackup $action): int
    {
        if (! $this->option('confirm')) {
            $this->error('Pass --confirm to restore. This replaces the database and uploaded files.');

            return self::FAILURE;
        }

        $database = $this->option('database');
        $filesPath = $this->option('files-path');
        try {
            $result = $action->handle(
                (string) $this->argument('archive'),
                is_string($database) && $database !== '' ? $database : null,
                is_string($filesPath) && $filesPath !== '' ? $filesPath : null,
            );
        } catch (Throwable $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }
        $this->info('Restored into '.$result['database'].'.');

        return self::SUCCESS;
    }
}
