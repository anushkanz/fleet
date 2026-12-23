<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use Illuminate\Support\Facades\DB;

class CreateSuperAdmin
{
    public function handle(string $name, string $email, string $password): User
    {
        return DB::transaction(function () use ($name, $email, $password): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);
            $user->assignRole(StaffRole::SuperAdmin->value);

            return $user;
        });
    }
}
