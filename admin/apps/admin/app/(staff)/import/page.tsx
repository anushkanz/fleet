import { notFound, redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import { importKinds, type SpreadsheetImport } from '@/lib/imports';
import { canOpen } from '@/lib/menu';
import { readUser } from '@/lib/session';
import { ScreenHeading } from '../../screen-heading';
import { ImportForm } from './import-form';
import { UndoImportForm } from './undo-form';

export default async function ImportPage() {
  const user = await readUser();
  if (!user) redirect('/sign-in');
  if (!canOpen(user.role, '/import')) notFound();

  const api = await staffApi();
  const { imports } = await api<{ imports: SpreadsheetImport[] }>('GET', '/imports');

  return (
    <main className="grid min-w-0 gap-6">
      <ScreenHeading title="Import" screen="/import" />
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">Templates</h2>
        <ul className="grid gap-2">
          {importKinds.map((kind) => (
            <li key={kind.value} className="flex flex-wrap gap-3">
              <span className="font-medium">{kind.label}</span>
              <a
                className="text-accent underline"
                href={`/import/templates/${kind.value}?format=csv`}
              >
                CSV
              </a>
              <a
                className="text-accent underline"
                href={`/import/templates/${kind.value}?format=xlsx`}
              >
                Excel
              </a>
            </li>
          ))}
        </ul>
      </section>
      <ImportForm />
      <section className="grid gap-3">
        <h2 className="text-lg font-medium">Recent imports</h2>
        {imports.length === 0 ? (
          <p className="text-muted">No imports yet.</p>
        ) : (
          <ul className="grid gap-4">
            {imports.map((item) => (
              <li
                key={item.id}
                className="grid gap-2 rounded-control border border-line bg-surface p-4"
              >
                <p className="font-medium">
                  {item.kind} · {item.rows} rows
                  {item.undone ? ' · Undone' : ''}
                </p>
                {item.can_undo ? <UndoImportForm id={item.id} /> : null}
                {!item.can_undo && !item.undone ? (
                  <p className="text-sm text-muted">
                    This import has been used and cannot be undone.
                  </p>
                ) : null}
              </li>
            ))}
          </ul>
        )}
      </section>
    </main>
  );
}
