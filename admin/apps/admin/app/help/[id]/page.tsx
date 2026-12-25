import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound } from 'next/navigation';
import { ScreenHeading } from '../../screen-heading';
import { articleById, canReadArticle } from '@/lib/help';
import { currentLanguage } from '@/lib/i18n';
import { readUser } from '@/lib/session';

export default async function HelpArticlePage({ params }: { params: Promise<{ id: string }> }) {
  const t = await getTranslator();
  const user = await readUser();
  const { id } = await params;
  const article = articleById(id, await currentLanguage());
  if (!article || !canReadArticle(article, user?.role ?? null)) notFound();

  return (
    <main className="grid max-w-3xl gap-6">
      <ScreenHeading title={article.title} screen="/help/{id}" />
      <p className="text-muted">{article.summary}</p>
      {article.body.split('\n\n').map((paragraph) => (
        <p key={paragraph}>{paragraph}</p>
      ))}
      <p>
        <Link href="/help" className="text-accent underline">
          {t('Back to help')}
        </Link>
      </p>
    </main>
  );
}
