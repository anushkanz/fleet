<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class DeactivateUser
{
    public function __construct(
        private readonly LastSuperAdmin $lastSuperAdmin,
        private readonly RecordHistory $history,
    ) {}

    public function handle(User $user, ?string $reason = null): User
    {
        return DB::transaction(function () use ($user, $reason): User {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($user->isDeactivated()) {
                throw new ConflictHttpException('This account is already deactivated.');
            }

            if ($this->lastSuperAdmin->isLastActive($user)) {
                throw new ConflictHttpException('The last active super admin cannot be deactivated.');
            }

            $user->forceFill(['deactivated_at' => now()])->save();
            $user->tokens()->delete();
            $this->history->handle('user', $user->ulid, 'deactivated', ['deactivated' => false], ['deactivated' => true], $reason);

            return $user->fresh() ?? $user;
        });
    }
}
