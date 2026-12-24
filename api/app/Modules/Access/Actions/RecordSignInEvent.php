<?php

namespace App\Modules\Access\Actions;

use App\Models\User;
use App\Modules\Access\Models\SignInEvent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Context;

class RecordSignInEvent
{
    public function handle(string $event, string $email, ?User $user = null, ?Request $request = null): void
    {
        $request ??= request();

        SignInEvent::query()->create([
            'user_id' => $user?->id,
            'email' => $email,
            'event' => $event,
            'ip_address' => $request->ip(),
            'user_agent' => $request->userAgent(),
            'request_id' => Context::get('request_id'),
        ]);
    }
}
