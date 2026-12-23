<?php

namespace App\Modules\Access\Http;

use App\Modules\Access\Actions\SetPassword;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rules\Password;

class SetPasswordController
{
    public function __invoke(Request $request, SetPassword $action): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'token' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::defaults()],
        ]);

        $action->handle($validated['email'], $validated['token'], $validated['password']);

        return response()->json(['message' => 'Password set.']);
    }
}
