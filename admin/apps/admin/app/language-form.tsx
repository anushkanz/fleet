'use client';

import { useT } from '@/app/i18n-provider';
import { changeLanguageAction } from '@/app/actions/language';
import { languageLabel, staffLanguages, type StaffLanguage } from '@/lib/languages';

export function LanguageForm({ language }: { language: StaffLanguage }) {
  const t = useT();

  return (
    <form action={changeLanguageAction} className="grid max-w-sm gap-1">
      <label htmlFor="language" className="text-sm font-medium">
        {t('Language')}
      </label>
      <select
        key={language}
        id="language"
        name="language"
        defaultValue={language}
        className="min-h-11 rounded-control border border-line bg-surface px-3"
        onChange={(event) => event.currentTarget.form?.requestSubmit()}
      >
        {staffLanguages.map((item) => (
          <option key={item} value={item}>
            {t(languageLabel(item))}
          </option>
        ))}
      </select>
    </form>
  );
}
