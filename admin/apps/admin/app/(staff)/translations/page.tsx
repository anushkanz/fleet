import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { redirect } from 'next/navigation';
import { Button } from '@fleet/ui';
import { saveTranslationAction } from '@/app/actions/language';
import { staffApi } from '@/lib/api';
import { loadCatalogs } from '@/lib/i18n';
import { readUser } from '@/lib/session';
import {
  filterTranslationRows,
  paginateTranslationRows,
  translationPageHref,
  type TranslationRow,
} from '@/lib/translations';
import { ScreenHeading } from '../../screen-heading';

type ReviewRow = { en: string; si: string; ta: string };

export default async function TranslationsPage({
  searchParams,
}: {
  searchParams: Promise<{ q?: string; page?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');

  const filters = await searchParams;
  const query = filters.q ?? '';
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
  const allRows: TranslationRow[] = keys.map((key) => ({
    key,
    en: review[key]?.en ?? key,
    si: overrideMap.get(`si:${key}`) ?? catalogs.si[key] ?? review[key]?.si ?? key,
    ta: overrideMap.get(`ta:${key}`) ?? catalogs.ta[key] ?? review[key]?.ta ?? key,
  }));
  const matched = filterTranslationRows(allRows, query);
  const paged = paginateTranslationRows(matched, filters.page);

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title={t('Translations')} screen="/translations" />
      <p className="text-muted">
        {t('Review and change the Sinhala and Tamil text. English stays as the source.')}
      </p>
      <form method="get" className="grid gap-3 rounded-control border border-line bg-surface p-4">
        <label className="grid gap-1">
          <span className="font-medium">{t('Search')}</span>
          <input
            name="q"
            defaultValue={query}
            className="min-h-11 rounded-control border border-line bg-surface px-3"
          />
        </label>
        <div>
          <Button type="submit">{t('Filter')}</Button>
        </div>
      </form>
      {paged.rows.length === 0 ? (
        <p className="text-muted">{t('No translations match.')}</p>
      ) : (
        <ul className="grid gap-4">
          {paged.rows.map((row) => (
            <li
              key={row.key}
              className="grid gap-3 rounded-control border border-line bg-surface p-4"
            >
              <p className="font-medium">{row.en}</p>
              {(['si', 'ta'] as const).map((locale) => (
                <form key={locale} action={saveTranslationAction} className="grid gap-2">
                  <input type="hidden" name="locale" value={locale} />
                  <input type="hidden" name="key" value={row.key} />
                  <label className="grid gap-1">
                    <span>{locale === 'si' ? t('Sinhala') : t('Tamil')}</span>
                    <textarea
                      name="value"
                      defaultValue={row[locale]}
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
          ))}
        </ul>
      )}
      {paged.pages > 1 && (
        <nav className="flex flex-wrap gap-3">
          {paged.page > 1 && (
            <Link
              href={translationPageHref(query, paged.page - 1)}
              className="text-accent underline"
            >
              {t('Previous')}
            </Link>
          )}
          {paged.page < paged.pages && (
            <Link
              href={translationPageHref(query, paged.page + 1)}
              className="text-accent underline"
            >
              {t('Next')}
            </Link>
          )}
        </nav>
      )}
    </main>
  );
}
