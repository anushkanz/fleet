<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateUser
{
    public function __construct(
        private readonly SendUserInvitation $invite,
        private readonly RecordHistory $history,
    ) {}

    public function handle(string $name, string $email, StaffRole $role): User
    {
        return DB::transaction(function () use ($name, $email, $role): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => Str::lower($email),
                'password' => null,
            ]);
            $user->assignRole($role->value);
            $this->invite->handle($user);
            $this->history->handle('user', $user->ulid, 'created', null, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => $role->value,
            ]);

            return $user->fresh() ?? $user;
        });
    }
}
