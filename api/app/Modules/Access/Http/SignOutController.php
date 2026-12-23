<?php

namespace App\Modules\Access\Http;

use App\Models\User;
use App\Modules\Access\Actions\RecordSignInEvent;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Laravel\Sanctum\PersonalAccessToken;

class SignOutController
{
    public function __invoke(Request $request, RecordSignInEvent $record): JsonResponse
    {
        $user = $request->user();
        $token = $user?->currentAccessToken();

        if ($token instanceof PersonalAccessToken) {
            $token->delete();
        }

        if ($user instanceof User) {
            $record->handle('signed_out', $user->email, $user, $request);
        }

        Auth::forgetGuards();

        return response()->json(['message' => 'Signed out.']);
    }
}
