import { getTranslator } from '@/lib/i18n';
import Link from 'next/link';
import { notFound, redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { canOpen } from '@/lib/menu';
import { isListSlug, listLabel, listNames, type ListItem, type ListSlug } from '@/lib/lists';
import { readUser } from '@/lib/session';
import { AddListItemForm } from './add-form';
import { ListItemRow } from './item-row';
import { ScreenHeading } from '../../screen-heading';

export default async function ListsPage({
  searchParams,
}: {
  searchParams: Promise<{ list?: string }>;
}) {
  const t = await getTranslator();
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/lists')) notFound();

  const { list } = await searchParams;
  const selected: ListSlug = list && isListSlug(list) ? list : 'vehicle-types';
  const api = await staffApi();
  const { items } = await api<{ items: ListItem[] }>('GET', `/lists/${selected}`);

  return (
    <main className="grid gap-6">
      <ScreenHeading title={t('Lists')} screen="/lists" />
      <nav aria-label={t('Lists')} className="flex flex-wrap gap-2">
        {listNames.map((item) => (
          <Link
            key={item.slug}
            href={`/lists?list=${item.slug}`}
            className={`rounded-control px-3 py-2 ${item.slug === selected ? 'bg-accent text-accent-ink' : 'hover:bg-surface'}`}
          >
            {t(item.label)}
          </Link>
        ))}
      </nav>
      <section className="grid gap-4">
        <h2 className="text-xl font-semibold">{t(listLabel(selected))}</h2>
        <AddListItemForm list={selected} />
        <ul className="grid gap-3">
          {items.map((item) => (
            <ListItemRow key={item.id} item={item} />
          ))}
        </ul>
      </section>
    </main>
  );
}
