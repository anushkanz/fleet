import { getTranslator } from '@/lib/i18n';
import { notFound, redirect } from 'next/navigation';
import { canOpen, menuFor } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../screen-heading';

export default async function SectionPage({ params }: { params: Promise<{ section: string }> }) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');

  const { section } = await params;
  const href = `/${section}`;
  if (!canOpen(user.role, href)) notFound();

  const item = menuFor(user.role).find((entry) => entry.href === href);

  return (
    <main className="grid gap-2">
      <ScreenHeading title={t(item?.label ?? section)} screen={href} />
      <p className="text-muted">{t('This screen is being built.')}</p>
    </main>
  );
}
