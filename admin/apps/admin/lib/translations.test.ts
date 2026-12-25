import { expect, it } from 'vitest';
import {
  filterTranslationRows,
  paginateTranslationRows,
  translationPageHref,
  type TranslationRow,
} from './translations';

const rows: TranslationRow[] = [
  { key: 'Home', en: 'Home', si: 'මුල් පිටුව', ta: 'முகப்பு' },
  { key: 'Fuel', en: 'Fuel', si: 'ඉන්ධන', ta: 'எரிபொருள்' },
  { key: 'Save translation', en: 'Save translation', si: 'පරිවර්තනය සුරකින්න', ta: 'மொழிபெயர்ப்பைச் சேமி' },
];

it('searches the English key and the Sinhala and Tamil text', () => {
  expect(filterTranslationRows(rows, 'home').map((row) => row.key)).toEqual(['Home']);
  expect(filterTranslationRows(rows, 'ඉන්ධන').map((row) => row.key)).toEqual(['Fuel']);
  expect(filterTranslationRows(rows, 'சேமி').map((row) => row.key)).toEqual(['Save translation']);
  expect(filterTranslationRows(rows, 'missing')).toEqual([]);
});

it('pages the matching rows and keeps every key reachable', () => {
  const many = Array.from({ length: 25 }, (_, index) => ({
    key: `Key ${index + 1}`,
    en: `Key ${index + 1}`,
    si: `Key ${index + 1}`,
    ta: `Key ${index + 1}`,
  }));

  expect(paginateTranslationRows(many, '1', 20).rows).toHaveLength(20);
  expect(paginateTranslationRows(many, '2', 20).rows.map((row) => row.key)).toEqual([
    'Key 21',
    'Key 22',
    'Key 23',
    'Key 24',
    'Key 25',
  ]);
  expect(paginateTranslationRows(many, '99', 20).page).toBe(2);
  expect(paginateTranslationRows([], '1', 20)).toEqual({ rows: [], page: 1, pages: 1 });
});

it('keeps the search on the next page link', () => {
  expect(translationPageHref('Home', 2)).toBe('/translations?q=Home&page=2');
  expect(translationPageHref('', 1)).toBe('/translations');
});
