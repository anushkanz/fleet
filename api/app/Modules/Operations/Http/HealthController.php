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
        $healthy = ! in_array(false, $checks, true);

        return new JsonResponse([
            'status' => $healthy ? 'ok' : 'failed',
            'checks' => array_map(fn (bool $ok) => $ok ? 'ok' : 'failed', $checks),
        ], $healthy ? 200 : 503);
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
