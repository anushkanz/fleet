<?php

namespace App\Modules\Translations\Http;

use App\Models\User;
use App\Modules\History\Actions\RecordHistory;
use App\Modules\Translations\Enums\StaffLanguage;
use App\Modules\Translations\Models\TranslationOverride;
use App\Modules\Translations\Support\StaffTranslator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class TranslationController
{
    public function __construct(
        private readonly StaffTranslator $translator,
        private readonly RecordHistory $history,
    ) {}

    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        $locale = $this->translator->language($user)->value;

        return response()->json([
            'language' => $locale,
            'strings' => $this->translator->catalog($locale),
            'overrides' => TranslationOverride::query()
                ->orderBy('locale')
                ->orderBy('key')
                ->get()
                ->map(fn (TranslationOverride $override): array => [
                    'id' => $override->ulid,
                    'locale' => $override->locale,
                    'key' => $override->key,
                    'value' => $override->value,
                ])
                ->values(),
        ]);
    }

    public function review(Request $request): JsonResponse
    {
        abort_unless($request->user() instanceof User, 401);

        return response()->json([
            'strings' => $this->translator->review(),
        ]);
    }

    public function update(Request $request): JsonResponse
    {
        abort_unless($request->user() instanceof User, 401);

        $validated = $request->validate([
            'locale' => ['required', 'string', Rule::in([StaffLanguage::Sinhala->value, StaffLanguage::Tamil->value])],
            'key' => ['required', 'string', 'max:2000'],
            'value' => ['required', 'string', 'max:2000'],
        ]);

        $existing = TranslationOverride::query()
            ->where('locale', $validated['locale'])
            ->where('key', $validated['key'])
            ->first();

        $override = $this->translator->rememberOverride(
            $validated['locale'],
            $validated['key'],
            $validated['value'],
        );

        $this->history->handle('translation', (string) $override->ulid, $existing ? 'updated' : 'created', old: $existing ? [
            'locale' => $existing->locale,
            'key' => $existing->key,
            'value' => $existing->value,
        ] : null, new: [
            'locale' => $override->locale,
            'key' => $override->key,
            'value' => $override->value,
        ]);

        return response()->json([
            'override' => [
                'id' => $override->ulid,
                'locale' => $override->locale,
                'key' => $override->key,
                'value' => $override->value,
            ],
        ]);
    }
}
