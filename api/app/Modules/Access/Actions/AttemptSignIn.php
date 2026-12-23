<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Services\AuthChallengeStore;
use App\Modules\Access\Services\TwoFactorService;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AttemptSignIn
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
    public function handle(string $email, #[\SensitiveParameter] string $password): array
    {
        $email = strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();

        if ($user === null || $user->password === null || ! Hash::check($password, $user->password)) {
            $this->record->handle('failed_sign_in', $email, $user);
            throw ValidationException::withMessages([
                'email' => ['These credentials do not match our records.'],
            ]);
        }

        if ($user->isDeactivated()) {
            $this->record->handle('failed_sign_in', $email, $user);
            throw ValidationException::withMessages([
                'email' => ['This account has been deactivated.'],
            ]);
        }

        if ($user->hasTwoFactorEnabled()) {
            return [
                'status' => 'two_factor_required',
                'challenge_token' => $this->challenges->put([
                    'user_id' => $user->id,
                    'type' => 'challenge',
                ]),
            ];
        }

        if ($user->requiresTwoFactor()) {
            $secret = $this->twoFactor->generateSecret();

            return [
                'status' => 'two_factor_setup_required',
                'setup_token' => $this->challenges->put([
                    'user_id' => $user->id,
                    'type' => 'setup',
                    'secret' => $secret,
                ]),
                'secret' => $secret,
                'otpauth_url' => $this->twoFactor->provisioningUri($user, $secret),
            ];
        }

        return $this->tokens->handle($user);
    }
}
