<?php

namespace App\Modules\Reports\Jobs;

use App\Modules\Reports\Models\ReportExport;
use App\Modules\Reports\Notifications\ReportExportReadyNotification;
use App\Modules\Reports\Support\ReportExportBuilder;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GenerateReportExportJob implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public function __construct(public int $exportId) {}

    public function handle(ReportExportBuilder $builder): void
    {
        $export = ReportExport::query()->with('user')->find($this->exportId);
        if (! $export instanceof ReportExport || $export->status !== 'queued') {
            return;
        }

        try {
            $built = $builder->build($export);
            $disk = 'files';
            $path = 'report-exports/'.$export->ulid;
            Storage::disk($disk)->put($path, $built['contents']);

            $export->fill([
                'status' => 'ready',
                'disk' => $disk,
                'path' => $path,
                'original_name' => $built['filename'],
                'mime' => $built['mime'],
                'ready_at' => now(),
                'failure_message' => null,
            ])->save();

            if (! $export->user->isDeactivated()) {
                Notification::sendNow($export->user, new ReportExportReadyNotification($export));
            }
        } catch (Throwable $e) {
            throw $e;
        }
    }

    public function failed(?Throwable $e): void
    {
        ReportExport::query()
            ->where('id', $this->exportId)
            ->where('status', 'queued')
            ->update([
                'status' => 'failed',
                'failure_message' => 'The export could not be written.',
            ]);
    }
}
