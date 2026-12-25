import type { ReportExport } from '@/lib/report-exports';
import type { ReportPeriod } from '@/lib/reports';
import { ReportExportForm } from './export-form';
import { ReportExportList } from './exports';

export function ReportExportPanel({
  report,
  period,
  filters,
  returnTo,
  exports,
  exported,
}: {
  report: string;
  period: ReportPeriod;
  filters: { vehicle?: string; group?: string; driver?: string };
  returnTo: string;
  exports: ReportExport[];
  exported?: string;
}) {
  return (
    <section className="grid gap-4">
      <h2 className="text-lg font-medium">Export</h2>
      {exported === '1' && (
        <p className="text-muted">The export has started. Download it here when it is ready.</p>
      )}
      <ReportExportForm report={report} period={period} filters={filters} returnTo={returnTo} />
      <ReportExportList exports={exports} />
    </section>
  );
}
