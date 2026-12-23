<?php

namespace App\Modules\Access\Http;

use App\Modules\Access\Actions\ConfirmTwoFactorSetup;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class TwoFactorSetupController
{
    public function __invoke(Request $request, ConfirmTwoFactorSetup $action): JsonResponse
    {
        $validated = $request->validate([
            'setup_token' => ['required', 'string'],
            'code' => ['required', 'string'],
        ]);

        return response()->json($action->handle($validated['setup_token'], $validated['code']));
    }
}
