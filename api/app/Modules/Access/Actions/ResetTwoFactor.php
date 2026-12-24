<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\History\Actions\RecordHistory;

class ResetTwoFactor
{
    public function __construct(private readonly RecordHistory $history) {}

    public function handle(User $user): User
    {
        $wasEnabled = $user->hasTwoFactorEnabled();
        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $user->tokens()->delete();
        $this->history->handle('user', $user->ulid, 'two_factor_reset', ['two_factor_enabled' => $wasEnabled], ['two_factor_enabled' => false]);

        return $user->fresh() ?? $user;
    }
}
