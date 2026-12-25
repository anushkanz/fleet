import Link from 'next/link';
import { getTranslator, currentLanguage } from '@/lib/i18n';
import { articleForScreen } from '@/lib/help';

export async function HelpButton({ screen }: { screen: string }) {
  const locale = await currentLanguage();
  const t = await getTranslator();
  const article = articleForScreen(screen, locale);
  if (!article) return null;

  return (
    <Link
      href={`/help/${article.id}`}
      aria-label={`${t('Help for')} ${article.title}`}
      className="inline-flex size-11 items-center justify-center rounded-control border border-line bg-surface text-lg font-semibold hover:bg-canvas"
    >
      ?
    </Link>
  );
}
