<?php

namespace App\Modules\Backups\Actions;

use App\Modules\Backups\Support\BackupCipher;
use App\Modules\Backups\Support\BackupLog;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

class CreateBackup
{
    public function __construct(
        private readonly BackupCipher $cipher,
        private readonly BackupLog $log,
    ) {}

    public function handle(): string
    {
        $this->cipher->key();

        $stamp = Carbon::now('Asia/Colombo')->format('Ymd-His');
        $work = storage_path('app/private/backup-work/'.$stamp);
        File::ensureDirectoryExists($work.'/files');

        try {
            $this->dumpDatabase($work.'/database.dump');
            $this->copyFiles($work.'/files');
            File::put($work.'/manifest.json', json_encode([
                'created_at' => Carbon::now('Asia/Colombo')->toIso8601String(),
                'database' => (string) config('database.connections.pgsql.database'),
            ], JSON_THROW_ON_ERROR));

            $tar = $work.'.tar';
            $this->tar($work, $tar);
            $name = 'fleet-'.$stamp.'.tar.enc';
            Storage::disk('backups')->put($name, $this->cipher->encrypt((string) File::get($tar)));
            $this->pruneLocal();
            $this->log->write('backup', 'saved '.$name);

            return $name;
        } catch (\Throwable $e) {
            $this->log->write('backup-failed', $e->getMessage());
            throw $e;
        } finally {
            File::deleteDirectory($work);
            File::delete($work.'.tar');
        }
    }

    private function dumpDatabase(string $path): void
    {
        $config = config('database.connections.pgsql');
        $process = new Process([
            'pg_dump',
            '-Fc',
            '-h', (string) $config['host'],
            '-p', (string) $config['port'],
            '-U', (string) $config['username'],
            '-d', (string) $config['database'],
            '-f', $path,
        ], null, ['PGPASSWORD' => (string) $config['password']]);
        $process->setTimeout(300);
        $process->mustRun();
    }

    private function copyFiles(string $target): void
    {
        $disk = Storage::disk('files');
        foreach ($disk->allFiles() as $path) {
            $destination = $target.'/'.$path;
            File::ensureDirectoryExists(dirname($destination));
            File::put($destination, $disk->get($path));
        }
    }

    private function tar(string $source, string $tar): void
    {
        $process = new Process(['tar', '-cf', $tar, '-C', $source, '.']);
        $process->setTimeout(300);
        $process->mustRun();
    }

    private function pruneLocal(): void
    {
        if (config('backup.disk') !== 'local') {
            return;
        }

        $keepDays = (int) config('backup.keep_days');
        $cutoff = Carbon::now('Asia/Colombo')->subDays($keepDays)->getTimestamp();
        $disk = Storage::disk('backups');
        foreach ($disk->files() as $file) {
            if ($disk->lastModified($file) < $cutoff) {
                $disk->delete($file);
            }
        }
    }
}
