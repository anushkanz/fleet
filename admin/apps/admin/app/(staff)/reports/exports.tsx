import Link from 'next/link';
import { reportExportLabels, type ReportExport } from '@/lib/report-exports';
import { ExportRefresh } from './export-refresh';

export function ReportExportList({ exports }: { exports: ReportExport[] }) {
  const queued = exports.some((item) => item.status === 'queued');

  return (
    <section className="grid gap-3">
      <h2 className="text-lg font-medium">Your exports</h2>
      <ExportRefresh queued={queued} />
      {exports.length === 0 ? (
        <p className="text-muted">No exports yet.</p>
      ) : (
        <ul className="grid gap-2">
          {exports.map((item) => (
            <li key={item.id}>
              {reportExportLabels[item.report] ?? item.report} · {item.format.toUpperCase()} ·{' '}
              {item.from} to {item.to} · {item.include_charts ? 'With charts' : 'Without charts'} ·{' '}
              {item.status}
              {item.status === 'ready' && (
                <>
                  {' · '}
                  <Link href={`/reports/exports/${item.id}/file`} className="text-accent underline">
                    Download
                  </Link>
                </>
              )}
              {item.failure_message ? ` · ${item.failure_message}` : ''}
            </li>
          ))}
        </ul>
      )}
    </section>
  );
}
