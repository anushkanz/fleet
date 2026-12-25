import { ApiError } from '@fleet/api-client';
import { staffApi } from '@/lib/api';
import type { ReportExport } from '@/lib/report-exports';
import {
  apiReportPath,
  periodFromSearch,
  type ReportLookups,
  type ReportSearch,
} from '@/lib/reports';

export async function loadLookups(): Promise<ReportLookups> {
  const api = await staffApi();
  return api<ReportLookups>('GET', '/reports/lookups');
}

export async function loadExports(): Promise<ReportExport[]> {
  const api = await staffApi();
  const { exports } = await api<{ exports: ReportExport[] }>('GET', '/reports/exports');
  return exports;
}

export async function loadReport<T>(
  path: string,
  search: ReportSearch,
  extra: { vehicle?: string; group?: string; driver?: string } = {},
): Promise<{ period: { from: string; to: string }; report: T } | { error: string }> {
  const period = periodFromSearch(search);
  const api = await staffApi();
  try {
    const { report } = await api<{ report: T }>(
      'GET',
      apiReportPath(path, period, {
        vehicle: extra.vehicle ?? search.vehicle,
        group: extra.group ?? search.group,
        driver: extra.driver ?? search.driver,
      }),
    );
    return { period, report };
  } catch (error) {
    if (error instanceof ApiError && error.status === 422) {
      return { error: error.message };
    }
    if (error instanceof ApiError && (error.status === 403 || error.status === 404)) {
      throw error;
    }
    throw error;
  }
}
