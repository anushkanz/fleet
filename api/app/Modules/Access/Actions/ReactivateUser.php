<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\History\Actions\RecordHistory;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class ReactivateUser
{
    public function __construct(private readonly RecordHistory $history) {}

    public function handle(User $user): User
    {
        if (! $user->isDeactivated()) {
            throw new ConflictHttpException('This account is already active.');
        }

        $user->forceFill(['deactivated_at' => null])->save();
        $this->history->handle('user', $user->ulid, 'reactivated', ['deactivated' => true], ['deactivated' => false]);

        return $user->fresh() ?? $user;
    }
}
