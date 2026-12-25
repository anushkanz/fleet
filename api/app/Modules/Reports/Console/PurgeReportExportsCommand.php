<?php

namespace App\Modules\Reports\Console;

use App\Modules\Reports\Models\ReportExport;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class PurgeReportExportsCommand extends Command
{
    protected $signature = 'fleet:purge-report-exports';

    protected $description = 'Remove report export files older than 30 days';

    public function handle(): int
    {
        $exports = ReportExport::query()
            ->where('expires_at', '<=', now())
            ->whereIn('status', ['queued', 'ready', 'failed'])
            ->get();

        foreach ($exports as $export) {
            if ($export->disk !== null && $export->path !== null) {
                Storage::disk($export->disk)->delete($export->path);
            }

            $export->fill([
                'status' => 'expired',
                'disk' => null,
                'path' => null,
                'mime' => null,
            ])->save();
        }

        $this->info('Expired '.$exports->count().' report exports.');

        return self::SUCCESS;
    }
}
