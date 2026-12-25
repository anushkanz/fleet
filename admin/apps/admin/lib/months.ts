export type ClosedMonth = {
  id: string;
  year: number;
  month: number;
  closed: boolean;
  closed_at: string;
  closed_by: { id: string; name: string };
  reopened_at: string | null;
  reopened_by: { id: string; name: string } | null;
};

export type MonthChange = {
  id: string;
  year: number;
  month: number;
  record_type: string;
  record_id: string;
  action: string;
  reason: string;
  who: { id: string; name: string };
  when: string;
};

const monthNames = [
  'January',
  'February',
  'March',
  'April',
  'May',
  'June',
  'July',
  'August',
  'September',
  'October',
  'November',
  'December',
];

export function monthLabel(year: number, month: number): string {
  return `${monthNames[month - 1] ?? month} ${year}`;
}
