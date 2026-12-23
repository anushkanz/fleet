<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Services\AuthChallengeStore;
use App\Modules\Access\Services\TwoFactorService;
use Illuminate\Validation\ValidationException;

class ConfirmTwoFactorSetup
{
    public const MAX_WRONG_CODES = 5;

    public function __construct(
        private readonly AuthChallengeStore $challenges,
        private readonly TwoFactorService $twoFactor,
        private readonly IssueStaffToken $tokens,
        private readonly RecordSignInEvent $record,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function handle(string $setupToken, string $code): array
    {
        $payload = $this->challenges->get($setupToken);

        if ($payload === null || $payload['type'] !== 'setup' || empty($payload['secret'])) {
            throw ValidationException::withMessages([
                'setup_token' => ['This two-step setup is invalid or has expired.'],
            ]);
        }

        $user = User::query()->find($payload['user_id']);

        if ($user === null || $user->isDeactivated()) {
            $this->challenges->forget($setupToken);
            throw ValidationException::withMessages([
                'setup_token' => ['This two-step setup is invalid or has expired.'],
            ]);
        }

        if (! $this->twoFactor->verifySecret($payload['secret'], $code)) {
            $this->challenges->recordFailure($setupToken, self::MAX_WRONG_CODES);
            $this->record->handle('failed_sign_in', $user->email, $user);
            throw ValidationException::withMessages([
                'code' => ['The two-step code is not valid.'],
            ]);
        }

        $this->challenges->forget($setupToken);

        $user->forceFill([
            'two_factor_secret' => $payload['secret'],
            'two_factor_confirmed_at' => now(),
        ])->save();

        return $this->tokens->handle($user->fresh() ?? $user);
    }
}
