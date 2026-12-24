<?php

namespace App\Modules\Access\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

class AuthChallengeStore
{
    private const TTL_SECONDS = 300;

    /**
     * @param  array{user_id: int, type: string, secret?: string}  $payload
     */
    public function put(array $payload): string
    {
        $token = Str::random(64);
        Cache::put($this->key($token), $payload, self::TTL_SECONDS);

        return $token;
    }

    /**
     * @return array{user_id: int, type: string, secret?: string, attempts?: int}|null
     */
    public function pull(string $token): ?array
    {
        $payload = $this->get($token);
        $this->forget($token);

        return $payload;
    }

    /**
     * @return array{user_id: int, type: string, secret?: string, attempts?: int}|null
     */
    public function get(string $token): ?array
    {
        /** @var array{user_id: int, type: string, secret?: string, attempts?: int}|null $payload */
        $payload = Cache::get($this->key($token));

        return $payload;
    }

    public function recordFailure(string $token, int $maxAttempts): void
    {
        $payload = Cache::get($this->key($token));

        if (! is_array($payload)) {
            return;
        }

        $attempts = (int) ($payload['attempts'] ?? 0) + 1;

        if ($attempts >= $maxAttempts) {
            $this->forget($token);

            return;
        }

        $payload['attempts'] = $attempts;
        Cache::put($this->key($token), $payload, self::TTL_SECONDS);
    }

    public function forget(string $token): void
    {
        Cache::forget($this->key($token));
    }

    private function key(string $token): string
    {
        return 'auth.challenge.'.$token;
    }
}
