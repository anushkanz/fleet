<?php

namespace App\Modules\Backups\Actions;

use App\Modules\Backups\Support\BackupCipher;
use App\Modules\Backups\Support\BackupLog;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class RestoreBackup
{
    public function __construct(
        private readonly BackupCipher $cipher,
        private readonly BackupLog $log,
    ) {}

    /**
     * @return array{database: string, files: string}
     */
    public function handle(string $archive, ?string $database = null, ?string $filesPath = null): array
    {
        $disk = Storage::disk('backups');
        if (! $disk->exists($archive) && ! is_file($archive)) {
            throw new RuntimeException('The backup archive was not found.');
        }

        $boxed = $disk->exists($archive) ? (string) $disk->get($archive) : (string) File::get($archive);
        $work = storage_path('app/private/backup-restore/'.uniqid('restore-', true));
        File::ensureDirectoryExists($work);

        try {
            $tar = $work.'.tar';
            File::put($tar, $this->cipher->decrypt($boxed));
            $extract = new Process(['tar', '-xf', $tar, '-C', $work]);
            $extract->setTimeout(300);
            $extract->mustRun();

            $targetDatabase = $database ?: (string) config('database.connections.pgsql.database');
            $this->restoreDatabase($work.'/database.dump', $targetDatabase);

            $targetFiles = $filesPath ?: $this->filesRoot();
            File::ensureDirectoryExists($targetFiles);
            if (is_dir($work.'/files')) {
                File::copyDirectory($work.'/files', $targetFiles);
            }

            $this->log->write('restore', $archive.' -> '.$targetDatabase);

            return ['database' => $targetDatabase, 'files' => $targetFiles];
        } catch (\Throwable $e) {
            $this->log->write('restore-failed', $e->getMessage());
            throw $e;
        } finally {
            File::deleteDirectory($work);
            File::delete($work.'.tar');
        }
    }

    private function restoreDatabase(string $dump, string $database): void
    {
        if (! is_file($dump)) {
            throw new RuntimeException('The backup archive has no database dump.');
        }

        $config = config('database.connections.pgsql');
        $process = new Process([
            'pg_restore',
            '--clean',
            '--if-exists',
            '--no-owner',
            '-h', (string) $config['host'],
            '-p', (string) $config['port'],
            '-U', (string) $config['username'],
            '-d', $database,
            $dump,
        ], null, ['PGPASSWORD' => (string) $config['password']]);
        $process->setTimeout(300);
        $process->run();
        if (! in_array($process->getExitCode(), [0, 1], true)) {
            throw new RuntimeException(trim($process->getErrorOutput()) ?: 'pg_restore failed.');
        }
    }

    private function filesRoot(): string
    {
        $disk = config('filesystems.disks.files');

        return is_array($disk) && isset($disk['root']) ? (string) $disk['root'] : storage_path('app/private/files');
    }
}
