export const translationPageSize = 20;

export type TranslationRow = {
  key: string;
  en: string;
  si: string;
  ta: string;
};

export function filterTranslationRows(rows: TranslationRow[], query: string): TranslationRow[] {
  const needle = query.trim().toLowerCase();
  if (needle === '') return rows;
  return rows.filter((row) =>
    [row.key, row.en, row.si, row.ta].some((value) => value.toLowerCase().includes(needle)),
  );
}

export function paginateTranslationRows(
  rows: TranslationRow[],
  pageValue: string | undefined,
  size = translationPageSize,
): { rows: TranslationRow[]; page: number; pages: number } {
  const pages = Math.max(1, Math.ceil(rows.length / size));
  const parsed = Number.parseInt(pageValue ?? '1', 10);
  const page = Number.isFinite(parsed) ? Math.min(Math.max(parsed, 1), pages) : 1;
  const start = (page - 1) * size;
  return { rows: rows.slice(start, start + size), page, pages };
}

export function translationPageHref(query: string, page: number): string {
  const params = new URLSearchParams();
  if (query.trim() !== '') params.set('q', query.trim());
  if (page > 1) params.set('page', String(page));
  const search = params.toString();
  return search === '' ? '/translations' : `/translations?${search}`;
}
