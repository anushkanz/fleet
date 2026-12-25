<?php

namespace App\Modules\Backups\Support;

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\File;

class BackupLog
{
    public function write(string $event, string $detail): void
    {
        $line = Carbon::now('Asia/Colombo')->toIso8601String().' '.$event.' '.$detail.PHP_EOL;
        File::append(storage_path('logs/backup.log'), $line);
    }
}
