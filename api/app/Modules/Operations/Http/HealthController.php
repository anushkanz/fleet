<?php

namespace App\Modules\Operations\Http;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Redis;
use Throwable;

/** Used by the deploy and the uptime check. Says which part is down, never why: the reason goes to the log. */
class HealthController
{
    public function __invoke(): JsonResponse
    {
        $checks = [
            'database' => $this->works(fn () => DB::select('select 1')),
            'redis' => $this->works(fn () => Redis::connection()->command('ping')),
        ];
        $payload = [
            'status' => in_array(false, $checks, true) ? 'failed' : 'ok',
            'checks' => [
                'database' => $checks['database'] ? 'ok' : 'failed',
                'redis' => $checks['redis'] ? 'ok' : 'failed',
            ],
        ];

        if ($payload['status'] === 'ok') {
            return response()->json($payload);
        }

        return response()->json($payload, 503);
    }

    private function works(callable $check): bool
    {
        try {
            $check();

            return true;
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }
}
