'use client';

import { Button, Field, Notice } from '@fleet/ui';
import { useActionState } from 'react';
import { renameListItemAction, switchListItemAction } from '@/app/actions/lists';
import type { ListItem } from '@/lib/lists';

export function ListItemRow({ item }: { item: ListItem }) {
  const rename = renameListItemAction.bind(null, item.list, item.id);
  const [error, formAction, pending] = useActionState(rename, null);

  return (
    <li className="grid gap-3 rounded-control border border-line bg-surface p-4">
      {error && <Notice look="danger">{error}</Notice>}
      <form action={formAction} className="flex flex-wrap items-end gap-3">
        <Field label="Name" name="name" defaultValue={item.name} required />
        <Button type="submit" look="secondary" busy={pending}>
          Save
        </Button>
      </form>
      <p className="text-sm text-muted">{item.active ? 'On' : 'Off'}</p>
      <form action={switchListItemAction.bind(null, item.list, item.id, !item.active)}>
        <button type="submit" className="text-accent underline">
          {item.active ? 'Switch off' : 'Switch on'}
        </button>
      </form>
    </li>
  );
}
