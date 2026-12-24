<?php

namespace App\Modules\Access\Http;

use App\Modules\Access\Actions\VerifyTwoFactorChallenge;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TwoFactorChallengeController
{
    public function __invoke(Request $request, VerifyTwoFactorChallenge $action): JsonResponse
    {
        $validated = $request->validate([
            'challenge_token' => ['required', 'string'],
            'code' => ['required', 'string'],
        ]);

        return response()->json($action->handle($validated['challenge_token'], $validated['code']));
    }
}
