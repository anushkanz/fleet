<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Notifications\PasswordLinkNotification;
use Illuminate\Support\Facades\Password;

class SendUserInvitation
{
    public function handle(User $user): void
    {
        $token = Password::broker()->createToken($user);
        $user->notify(new PasswordLinkNotification($token));
    }
}
