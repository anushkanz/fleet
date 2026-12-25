<?php

namespace App\Modules\Backups\Actions;

use App\Modules\Backups\Support\BackupLog;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Symfony\Component\Process\Process;

class RunRestoreTest
{
    public function __construct(
        private readonly CreateBackup $createBackup,
        private readonly RestoreBackup $restoreBackup,
        private readonly BackupLog $log,
    ) {}

    public function handle(): string
    {
        $marker = 'backup-restore-marker.txt';
        Storage::disk('files')->put($marker, 'restore-test');

        $archive = $this->createBackup->handle();
        $database = 'fleet_backup_restore';
        $filesPath = storage_path('app/private/backup-restore-files');
        File::deleteDirectory($filesPath);

        $this->recreateDatabase($database);

        try {
            $this->restoreBackup->handle($archive, $database, $filesPath);
            $tables = $this->tableCount($database);
            if ($tables < 1) {
                throw new RuntimeException('The restore test found no tables.');
            }
            if (! is_file($filesPath.'/'.$marker) || File::get($filesPath.'/'.$marker) !== 'restore-test') {
                throw new RuntimeException('The restore test did not recover the uploaded files.');
            }

            $detail = 'ok archive='.$archive.' tables='.$tables;
            $this->log->write('restore-test', $detail);
            File::put(storage_path('logs/backup-restore.log'), $detail.PHP_EOL);

            return $detail;
        } catch (\Throwable $e) {
            $this->log->write('restore-test-failed', $e->getMessage());
            File::put(storage_path('logs/backup-restore.log'), 'failed '.$e->getMessage().PHP_EOL);
            throw $e;
        } finally {
            Storage::disk('files')->delete($marker);
            File::deleteDirectory($filesPath);
            $this->dropDatabase($database);
        }
    }

    private function recreateDatabase(string $database): void
    {
        $this->dropDatabase($database);
        $this->psql('postgres', 'CREATE DATABASE '.$database.' OWNER '.config('database.connections.pgsql.username'));
    }

    private function dropDatabase(string $database): void
    {
        $this->psql('postgres', 'DROP DATABASE IF EXISTS '.$database);
    }

    private function tableCount(string $database): int
    {
        $output = $this->psql($database, "SELECT count(*) FROM information_schema.tables WHERE table_schema = 'public'");

        return (int) trim($output);
    }

    private function psql(string $database, string $sql): string
    {
        $config = config('database.connections.pgsql');
        $process = new Process([
            'psql',
            '-h', (string) $config['host'],
            '-p', (string) $config['port'],
            '-U', (string) $config['username'],
            '-d', $database,
            '-tAc', $sql,
        ], null, ['PGPASSWORD' => (string) $config['password']]);
        $process->setTimeout(60);
        $process->mustRun();

        return $process->getOutput();
    }
}
