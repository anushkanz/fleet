<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use Illuminate\Auth\Passwords\PasswordBroker;
use Illuminate\Support\Facades\Password;
use Illuminate\Validation\ValidationException;

class SetPassword
{
    public function handle(string $email, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): void
    {
        $email = strtolower(trim($email));
        $user = User::query()->where('email', $email)->first();

        if ($user === null || $user->isDeactivated()) {
            $this->fail();
        }

        /** @var PasswordBroker $broker */
        $broker = Password::broker();

        $status = $broker->reset(
            ['email' => $email, 'token' => $token, 'password' => $password],
            function (User $user, string $password): void {
                $user->forceFill([
                    'password' => $password,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
                $user->tokens()->delete();
            },
        );

        if ($status !== PasswordBroker::PASSWORD_RESET) {
            $this->fail();
        }
    }

    private function fail(): never
    {
        throw ValidationException::withMessages([
            'token' => ['This password link is invalid or has expired.'],
        ]);
    }
}
