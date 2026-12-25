import { readFileSync } from 'node:fs';
import path from 'node:path';
import { staffApi } from './api';
import { isStaffLanguage, type StaffLanguage } from './languages';
import { readToken, readUser } from './session';
import { translator, type TranslationMap } from './translate';

type Catalogs = { si: TranslationMap; ta: TranslationMap };

let cached: Catalogs | null = null;

export function loadCatalogs(): Catalogs {
  if (cached) return cached;
  const dir = path.join(process.cwd(), 'messages');
  cached = {
    si: JSON.parse(readFileSync(path.join(dir, 'si.json'), 'utf8')) as TranslationMap,
    ta: JSON.parse(readFileSync(path.join(dir, 'ta.json'), 'utf8')) as TranslationMap,
  };
  return cached;
}

export async function currentLanguage(): Promise<StaffLanguage> {
  const user = await readUser();
  if (user && isStaffLanguage(user.language)) return user.language;
  return 'en';
}

export async function loadOverrides(locale: StaffLanguage): Promise<TranslationMap> {
  const token = await readToken();
  if (!token || locale === 'en') return {};
  try {
    const api = await staffApi();
    const answer = await api<{
      overrides: { locale: string; key: string; value: string }[];
    }>('GET', '/translations');
    const map: TranslationMap = {};
    for (const row of answer.overrides) {
      if (row.locale === locale) map[row.key] = row.value;
    }
    return map;
  } catch {
    return {};
  }
}

export async function getTranslator() {
  const locale = await currentLanguage();
  const catalogs = loadCatalogs();
  const overrides = await loadOverrides(locale);
  return translator(locale, catalogs, overrides);
}
