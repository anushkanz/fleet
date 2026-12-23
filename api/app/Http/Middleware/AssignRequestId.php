<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/** Gives every request an id that is on the response, in every log line and in the change history. */
class AssignRequestId
{
    public const HEADER = 'X-Request-Id';

    public function handle(Request $request, Closure $next): Response
    {
        $id = (string) $request->header(self::HEADER);

        // The staff app may pass its own id. Anything else is replaced, so nothing odd reaches the logs.
        if (! Str::isUlid($id) && ! Str::isUuid($id)) {
            $id = (string) Str::ulid();
        }

        Context::add('request_id', $id);

        $response = $next($request);
        $response->headers->set(self::HEADER, $id);

        return $response;
    }
}
