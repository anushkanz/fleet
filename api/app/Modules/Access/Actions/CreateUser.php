<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CreateUser
{
    public function __construct(private readonly SendUserInvitation $invite) {}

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

            return $user->fresh() ?? $user;
        });
    }
}
