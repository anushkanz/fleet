'use client';

import { useT } from '@/app/i18n-provider';

import { useActionState } from 'react';
import { Button, Notice } from '@fleet/ui';
import { exportReportAction } from '@/app/actions/reports';
import type { ReportPeriod } from '@/lib/reports';

export function ReportExportForm({
  report,
  period,
  filters,
  returnTo,
}: {
  report: string;
  period: ReportPeriod;
  filters: { vehicle?: string; group?: string; driver?: string };
  returnTo: string;
}) {
  const t = useT();
  const [error, action, pending] = useActionState(exportReportAction, null);

  return (
    <form action={action} className="grid max-w-xl gap-4">
      <input type="hidden" name="report" value={report} />
      <input type="hidden" name="from" value={period.from} />
      <input type="hidden" name="to" value={period.to} />
      <input type="hidden" name="vehicle" value={filters.vehicle ?? ''} />
      <input type="hidden" name="group" value={filters.group ?? ''} />
      <input type="hidden" name="driver" value={filters.driver ?? ''} />
      <input type="hidden" name="return_to" value={returnTo} />
      <div className="grid gap-1">
        <label htmlFor="report-export-format" className="font-medium">
          {t('Export format')}
        </label>
        <select
          id="report-export-format"
          name="format"
          defaultValue="xlsx"
          className="min-h-11 rounded-control border border-line bg-surface px-3 focus-visible:outline-2 focus-visible:outline-accent"
        >
          <option value="xlsx">{t('Excel')}</option>
          <option value="pdf">{t('PDF')}</option>
        </select>
      </div>
      <label className="flex min-h-11 items-center gap-2">
        <input type="checkbox" name="include_charts" value="1" defaultChecked />
        {t('Include charts')}
      </label>
      {error && <Notice look="danger">{error}</Notice>}
      <Button type="submit" disabled={pending}>
        {pending ? t('Starting export') : t('Export')}
      </Button>
      <p className="text-sm text-muted">
        {t(
          'Every export runs in the background. When it is ready you can download it here and you also receive an email. Files are kept for 30 days. The file includes the figures and the entries and invoices behind each total.',
        )}
      </p>
    </form>
  );
}
