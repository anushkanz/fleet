<?php

namespace App\Modules\Access\Http;

use App\Modules\Access\Actions\SendForgotPasswordLink;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ForgotPasswordController
{
    public function __invoke(Request $request, SendForgotPasswordLink $action): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $action->handle($validated['email']);

        return response()->json([
            'message' => 'If that email is in the system, a password link has been sent.',
        ]);
    }
}
