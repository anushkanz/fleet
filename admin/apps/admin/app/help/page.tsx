import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { ScreenHeading } from '../screen-heading';
import { searchArticles, visibleArticles } from '@/lib/help';
import { currentLanguage } from '@/lib/i18n';
import { readUser } from '@/lib/session';

export default async function HelpPage({
  searchParams,
}: {
  searchParams: Promise<{ q?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  const { q = '' } = await searchParams;
  const articles = searchArticles(visibleArticles(user?.role ?? null, await currentLanguage()), q);

  return (
    <main className="grid max-w-3xl gap-6">
      <ScreenHeading title={t('Help')} screen="/help" />
      <form className="grid gap-2" action="/help">
        <label className="grid gap-1">
          <span>{t('Search')}</span>
          <input
            type="search"
            name="q"
            defaultValue={q}
            className="min-h-11 rounded-control border border-line bg-surface px-3"
          />
        </label>
        <button
          type="submit"
          className="inline-flex min-h-11 w-fit items-center rounded-control bg-accent px-4 font-medium text-accent-ink"
        >
          {t('Search')}
        </button>
      </form>
      {articles.length === 0 ? (
        <p className="text-muted">{t('No articles match that search.')}</p>
      ) : (
        <ul className="grid gap-3">
          {articles.map((article) => (
            <li key={article.id} className="rounded-control border border-line bg-surface p-4">
              <Link href={`/help/${article.id}`} className="font-medium text-accent underline">
                {article.title}
              </Link>
              <p className="text-sm text-muted">{article.summary}</p>
            </li>
          ))}
        </ul>
      )}
      <p>
        <Link href={user ? '/' : '/sign-in'} className="text-accent underline">
          {user ? t('Back to home') : t('Back to sign in')}
        </Link>
      </p>
    </main>
  );
}
