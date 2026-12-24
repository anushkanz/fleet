<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Enums\StaffRole;
use App\Modules\History\Actions\RecordHistory;
use Illuminate\Support\Facades\DB;

class CreateSuperAdmin
{
    public function __construct(private readonly RecordHistory $history) {}

    public function handle(string $name, string $email, string $password): User
    {
        return DB::transaction(function () use ($name, $email, $password): User {
            $user = User::query()->create([
                'name' => $name,
                'email' => $email,
                'password' => $password,
            ]);
            $user->assignRole(StaffRole::SuperAdmin->value);
            $this->history->handle('user', $user->ulid, 'created', null, [
                'name' => $user->name,
                'email' => $user->email,
                'role' => StaffRole::SuperAdmin->value,
            ]);

            return $user;
        });
    }
}
