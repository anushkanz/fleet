<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\History\Actions\RecordHistory;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ResendInvitation
{
    public function __construct(
        private readonly SendUserInvitation $invite,
        private readonly RecordHistory $history,
    ) {}

    public function handle(User $user): User
    {
        if ($user->isDeactivated()) {
            throw new ConflictHttpException('A deactivated account cannot be invited.');
        }

        if ($user->password !== null) {
            throw new ConflictHttpException('This account has already set a password.');
        }

        $this->invite->handle($user);
        $this->history->handle('user', $user->ulid, 'invitation_resent', null, ['email' => $user->email]);

        return $user;
    }
}
