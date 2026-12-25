import { getTranslator } from '@/lib/i18n';
import { redirect } from 'next/navigation';
import { saveTranslationAction } from '@/app/actions/language';
import { staffApi } from '@/lib/api';
import { loadCatalogs } from '@/lib/i18n';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../screen-heading';

type ReviewRow = { en: string; si: string; ta: string };

export default async function TranslationsPage() {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');

  const catalogs = loadCatalogs();
  let overrides: { locale: string; key: string; value: string }[] = [];
  let review: Record<string, ReviewRow> = {};
  try {
    const api = await staffApi();
    overrides = (
      await api<{ overrides: { locale: string; key: string; value: string }[] }>(
        'GET',
        '/translations',
      )
    ).overrides;
    review = (await api<{ strings: Record<string, ReviewRow> }>('GET', '/translations/review'))
      .strings;
  } catch {
    overrides = [];
    review = {};
  }

  const keys = Array.from(
    new Set([...Object.keys(catalogs.si), ...Object.keys(catalogs.ta), ...Object.keys(review)]),
  ).sort((left, right) => left.localeCompare(right));

  const overrideMap = new Map(overrides.map((row) => [`${row.locale}:${row.key}`, row.value]));

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Translations')} screen="/translations" />
      <p className="text-muted">
        {t('Review and change the Sinhala and Tamil text. English stays as the source.')}
      </p>
      <ul className="grid gap-4">
        {keys.map((key) => {
          const english = review[key]?.en ?? key;
          return (
            <li key={key} className="grid gap-3 rounded-control border border-line bg-surface p-4">
              <p className="font-medium">{english}</p>
              {(['si', 'ta'] as const).map((locale) => (
                <form key={locale} action={saveTranslationAction} className="grid gap-2">
                  <input type="hidden" name="locale" value={locale} />
                  <input type="hidden" name="key" value={key} />
                  <label className="grid gap-1">
                    <span>{locale === 'si' ? t('Sinhala') : t('Tamil')}</span>
                    <textarea
                      name="value"
                      defaultValue={
                        overrideMap.get(`${locale}:${key}`) ??
                        catalogs[locale][key] ??
                        review[key]?.[locale] ??
                        key
                      }
                      className="min-h-20 rounded-control border border-line bg-surface px-3 py-2"
                    />
                  </label>
                  <button
                    type="submit"
                    className="inline-flex min-h-11 w-fit items-center rounded-control bg-accent px-4 font-medium text-accent-ink"
                  >
                    {t('Save translation')}
                  </button>
                </form>
              ))}
            </li>
          );
        })}
      </ul>
    </main>
  );
}
