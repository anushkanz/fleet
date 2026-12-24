<?php

namespace App\Modules\Access\Http;

use App\Modules\Access\Actions\AttemptSignIn;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SignInController
{
    public function __invoke(Request $request, AttemptSignIn $action): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
        ]);

        return response()->json($action->handle($validated['email'], $validated['password']));
    }
}
