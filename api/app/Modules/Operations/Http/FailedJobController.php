<?php

namespace App\Modules\Operations\Http;

use App\Modules\Access\Enums\StaffPermission;
use App\Modules\Operations\Actions\RetryFailedJob;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FailedJobController
{
    public function index(Request $request): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::UsersManage->value), 403);

        $jobs = DB::table('failed_jobs')
            ->orderByDesc('failed_at')
            ->orderByDesc('id')
            ->get(['uuid', 'connection', 'queue', 'exception', 'failed_at']);

        return response()->json([
            'failed_jobs' => $jobs->map(fn (object $job): array => $this->payload($job))->values(),
        ]);
    }

    public function retry(Request $request, string $failedJob, RetryFailedJob $action): JsonResponse
    {
        abort_unless($request->user()?->can(StaffPermission::UsersManage->value), 403);

        $action->handle($failedJob);

        return response()->json(['retried' => true]);
    }

    /** @return array<string, mixed> */
    private function payload(object $job): array
    {
        $exception = (string) $job->exception;

        return [
            'id' => $job->uuid,
            'connection' => $job->connection,
            'queue' => $job->queue,
            'failed_at' => $job->failed_at,
            'exception' => Str::before($exception, "\n"),
        ];
    }
}
