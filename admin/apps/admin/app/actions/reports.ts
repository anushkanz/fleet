'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { staffApi } from '@/lib/api';
import type { ReportExport } from '@/lib/report-exports';
import { reportQuery, type ReportPeriod } from '@/lib/reports';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

export async function exportReportAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const period: ReportPeriod = {
    from: String(form.get('from') ?? ''),
    to: String(form.get('to') ?? ''),
  };
  const filters = {
    vehicle: String(form.get('vehicle') ?? '') || undefined,
    group: String(form.get('group') ?? '') || undefined,
    driver: String(form.get('driver') ?? '') || undefined,
  };
  const returnTo = String(form.get('return_to') ?? '/reports');

  try {
    const api = await staffApi();
    await api<{ export: ReportExport }>('POST', '/reports/exports', {
      report: String(form.get('report') ?? ''),
      format: String(form.get('format') ?? ''),
      include_charts: form.get('include_charts') === '1',
      from: period.from,
      to: period.to,
      vehicle: filters.vehicle ?? null,
      group: filters.group ?? null,
      driver: filters.driver ?? null,
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }

  revalidatePath('/reports');
  redirect(`${returnTo}?${reportQuery(period, filters)}&exported=1`);
}
