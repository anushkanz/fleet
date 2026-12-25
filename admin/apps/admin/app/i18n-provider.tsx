'use client';

import { createContext, useContext, type ReactNode } from 'react';
import type { StaffLanguage } from '@/lib/languages';
import { translator, type TranslationMap } from '@/lib/translate';

type I18nValue = {
  locale: StaffLanguage;
  t: (text: string) => string;
};

const I18nContext = createContext<I18nValue>({
  locale: 'en',
  t: (text) => text,
});

export function I18nProvider({
  locale,
  catalogs,
  overrides,
  children,
}: {
  locale: StaffLanguage;
  catalogs: { si: TranslationMap; ta: TranslationMap };
  overrides: TranslationMap;
  children: ReactNode;
}) {
  return (
    <I18nContext.Provider value={{ locale, t: translator(locale, catalogs, overrides) }}>
      {children}
    </I18nContext.Provider>
  );
}

export function useT() {
  return useContext(I18nContext).t;
}

export function useLocale() {
  return useContext(I18nContext).locale;
}
