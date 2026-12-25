<?php

namespace App\Modules\Translations\Http;

use App\Models\User;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Translations\Enums\StaffLanguage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class LanguageController
{
    public function __construct(private readonly RecordHistory $history) {}

    public function update(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $validated = $request->validate([
            'language' => ['required', 'string', Rule::enum(StaffLanguage::class)],
        ]);

        $old = $user->language;
        $user->language = $validated['language'];
        $user->save();

        $this->history->handle('user', (string) $user->ulid, 'language_changed', old: [
            'language' => $old,
        ], new: [
            'language' => $user->language,
        ]);

        return response()->json([
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'language' => $user->language,
                'roles' => $user->getRoleNames()->values()->all(),
            ],
        ]);
    }
}
