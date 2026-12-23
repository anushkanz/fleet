<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ResendInvitation
{
    public function __construct(private readonly SendUserInvitation $invite) {}

    public function handle(User $user): User
    {
        if ($user->isDeactivated()) {
            throw new ConflictHttpException('A deactivated account cannot be invited.');
        }

        if ($user->password !== null) {
            throw new ConflictHttpException('This account has already set a password.');
        }

        $this->invite->handle($user);

        return $user;
    }
}
