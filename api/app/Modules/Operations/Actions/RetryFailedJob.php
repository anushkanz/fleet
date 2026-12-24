<?php

namespace App\Modules\Operations\Actions;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

class RetryFailedJob
{
    public function handle(string $uuid): void
    {
        abort_unless(DB::table('failed_jobs')->where('uuid', $uuid)->exists(), 404);

        $status = Artisan::call('queue:retry', ['id' => [$uuid]]);

        abort_unless($status === 0, 409, 'The failed job could not be retried.');
    }
}
