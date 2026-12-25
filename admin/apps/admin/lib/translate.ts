import type { StaffLanguage } from './languages';

export type TranslationMap = Record<string, string>;

export function translate(
  locale: StaffLanguage,
  text: string,
  catalogs: { si: TranslationMap; ta: TranslationMap },
  overrides: TranslationMap = {},
): string {
  if (locale === 'en') return overrides[text] ?? text;
  return overrides[text] ?? catalogs[locale][text] ?? text;
}

export function translator(
  locale: StaffLanguage,
  catalogs: { si: TranslationMap; ta: TranslationMap },
  overrides: TranslationMap = {},
) {
  return (text: string) => translate(locale, text, catalogs, overrides);
}
