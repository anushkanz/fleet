<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReactivateUser
{
    public function handle(User $user): User
    {
        if (! $user->isDeactivated()) {
            throw new ConflictHttpException('This account is already active.');
        }

        $user->forceFill(['deactivated_at' => null])->save();

        return $user->fresh() ?? $user;
    }
}
