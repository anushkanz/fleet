<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Services\AuthChallengeStore;
use App\Modules\Access\Services\TwoFactorService;
use Illuminate\Validation\ValidationException;

class VerifyTwoFactorChallenge
{
    public function __construct(
        private readonly AuthChallengeStore $challenges,
        private readonly TwoFactorService $twoFactor,
        private readonly IssueStaffToken $tokens,
        private readonly RecordSignInEvent $record,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(string $challengeToken, string $code): array
    {
        $payload = $this->challenges->pull($challengeToken);

        if ($payload === null || $payload['type'] !== 'challenge') {
            throw ValidationException::withMessages([
                'challenge_token' => ['This two-step challenge is invalid or has expired.'],
            ]);
        }

        $user = User::query()->find($payload['user_id']);

        if ($user === null || $user->isDeactivated() || ! $user->hasTwoFactorEnabled()) {
            throw ValidationException::withMessages([
                'challenge_token' => ['This two-step challenge is invalid or has expired.'],
            ]);
        }

        if (! $this->twoFactor->verify($user, $code)) {
            $this->record->handle('failed_sign_in', $user->email, $user);
            throw ValidationException::withMessages([
                'code' => ['The two-step code is not valid.'],
            ]);
        }

        return $this->tokens->handle($user);
    }
}
