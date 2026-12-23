<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;

class UpdateUser
{
    public function __construct(
        private readonly LastSuperAdmin $lastSuperAdmin,
        private readonly RecordHistory $history,
    ) {}

    public function handle(User $user, string $name, string $email, StaffRole $role): User
    {
        return DB::transaction(function () use ($user, $name, $email, $role): User {
            $user = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $old = [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $user->getRoleNames()->first(),
            ];

            if ($this->lastSuperAdmin->wouldLoseLast($user, $role)) {
                throw new ConflictHttpException('The last active super admin cannot be demoted.');
            }

            $user->forceFill([
                'name' => $name,
                'email' => Str::lower($email),
            ])->save();
            $user->syncRoles([$role->value]);
            $this->history->handle('user', $user->ulid, 'updated', $old, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role->value,
            ]);

            return $user->fresh() ?? $user;
        });
    }
}
