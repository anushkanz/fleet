import { getTranslator } from '@/lib/i18n';
export async function ReportChart({
  title,
  rows,
}: {
  title: string;
  rows: {
    label: string;
    current: number;
    previous: number;
    currentLabel: string;
    previousLabel: string;
  }[];
}) {
  const t = await getTranslator();
  return (
    <section className="grid gap-3">
      <h2 className="text-lg font-medium">{title}</h2>
      <ul className="grid gap-3">
        {rows.map((row) => {
          const max = Math.max(row.current, row.previous, 1);
          return (
            <li key={t(row.label)} className="grid gap-1">
              <p className="text-sm font-medium">{t(row.label)}</p>
              <div className="grid gap-1">
                <div className="grid grid-cols-[7rem_1fr_auto] items-center gap-2 text-sm">
                  <span className="text-muted">{t('This period')}</span>
                  <span className="h-3 rounded-control bg-line">
                    <span
                      className="block h-3 rounded-control bg-accent"
                      style={{ width: `${(row.current / max) * 100}%` }}
                    />
                  </span>
                  <span>{row.currentLabel}</span>
                </div>
                <div className="grid grid-cols-[7rem_1fr_auto] items-center gap-2 text-sm">
                  <span className="text-muted">{t('Previous')}</span>
                  <span className="h-3 rounded-control bg-line">
                    <span
                      className="block h-3 rounded-control bg-ink/40"
                      style={{ width: `${(row.previous / max) * 100}%` }}
                    />
                  </span>
                  <span>{row.previousLabel}</span>
                </div>
              </div>
            </li>
          );
        })}
      </ul>
    </section>
  );
}
