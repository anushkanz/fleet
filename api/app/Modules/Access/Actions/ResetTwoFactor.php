<?php

namespace App\Modules\Access\Actions;

use App\Models\User;

class ResetTwoFactor
{
    public function handle(User $user): User
    {
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $user->tokens()->delete();

        return $user->fresh() ?? $user;
    }
}
