import Link from 'next/link';
import { articleForScreen } from '@/lib/help';

export function HelpButton({ screen }: { screen: string }) {
  const article = articleForScreen(screen);
  if (!article) return null;

  return (
    <Link
      href={`/help/${article.id}`}
      aria-label={`Help for ${article.title}`}
      className="inline-flex size-11 items-center justify-center rounded-control border border-line bg-surface text-lg font-semibold hover:bg-canvas"
    >
      ?
    </Link>
  );
}
