<?php

namespace App\Modules\Access\Actions;

use App\Models\User;

class IssueStaffToken
{
    public function __construct(private readonly RecordSignInEvent $record) {}

    /**
     * @return array{status: 'authenticated', token: string, token_type: 'Bearer', user: array{id: int, name: string, email: string, language: string, roles: list<string>}}
     */
    public function handle(User $user): array
    {
        $token = $user->createToken('staff')->plainTextToken;
        $this->record->handle('signed_in', $user->email, $user);

        return [
            'status' => 'authenticated',
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'language' => $user->language ?: 'en',
                'roles' => $user->getRoleNames()->values()->all(),
            ],
        ];
    }
}
