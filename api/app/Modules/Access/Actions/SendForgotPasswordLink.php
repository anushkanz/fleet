<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use Illuminate\Support\Facades\Password;

class SendForgotPasswordLink
{
    public function handle(string $email): void
    {
        $user = User::query()->where('email', strtolower(trim($email)))->first();

        if ($user === null || $user->isDeactivated()) {
            return;
        }

        Password::broker()->sendResetLink(['email' => $user->email]);
    }
}
