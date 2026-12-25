<?php

namespace App\Modules\Translations\Support;

use App\Models\User;
use App\Modules\Translations\Enums\StaffLanguage;
use App\Modules\Translations\Models\TranslationOverride;

class StaffTranslator
{
    /** @var array<string, array<string, string>>|null */
    private ?array $defaults = null;

    public function language(?User $user): StaffLanguage
    {
        $value = $user?->language;

        return StaffLanguage::tryFrom(is_string($value) ? $value : '') ?? StaffLanguage::English;
    }

    /**
     * @param  array<string, string|int>  $replace
     */
    public function line(?User $user, string $key, array $replace = []): string
    {
        $locale = $this->language($user)->value;
        $text = $this->catalog($locale)[$key] ?? $this->catalog(StaffLanguage::English->value)[$key] ?? $key;

        foreach ($replace as $name => $value) {
            $text = str_replace(':'.$name, (string) $value, $text);
        }

        return $text;
    }

    /** @return array<string, string> */
    public function catalog(string $locale): array
    {
        $defaults = $this->defaults();
        $english = $defaults[StaffLanguage::English->value] ?? [];
        $chosen = $defaults[$locale] ?? [];
        $overrides = $this->overrides()[$locale] ?? [];

        return [...$english, ...$chosen, ...$overrides];
    }

    /** @return array<string, array<string, string>> */
    public function review(): array
    {
        $keys = array_keys($this->defaults()[StaffLanguage::English->value] ?? []);
        $rows = [];
        foreach ($keys as $key) {
            $rows[$key] = [
                'en' => $this->catalog(StaffLanguage::English->value)[$key] ?? $key,
                'si' => $this->catalog(StaffLanguage::Sinhala->value)[$key] ?? $key,
                'ta' => $this->catalog(StaffLanguage::Tamil->value)[$key] ?? $key,
            ];
        }

        return $rows;
    }

    public function rememberOverride(string $locale, string $key, string $value): TranslationOverride
    {
        return TranslationOverride::query()->updateOrCreate(
            ['locale' => $locale, 'key' => $key],
            ['value' => $value],
        );
    }

    /** @return array<string, array<string, string>> */
    private function defaults(): array
    {
        if ($this->defaults !== null) {
            return $this->defaults;
        }

        $path = resource_path('lang/staff.json');
        $decoded = json_decode((string) file_get_contents($path), true);
        $this->defaults = is_array($decoded) ? $decoded : [];

        return $this->defaults;
    }

    /** @return array<string, array<string, string>> */
    private function overrides(): array
    {
        $rows = [];
        foreach (TranslationOverride::query()->get() as $override) {
            $rows[$override->locale][$override->key] = $override->value;
        }

        return $rows;
    }
}
