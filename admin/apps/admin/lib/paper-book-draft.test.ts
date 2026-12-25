import { expect, it } from 'vitest';
import {
  clearPaperBookDrafts,
  paperBookDraftKey,
  readPaperBookDraft,
  writePaperBookDraft,
  type DraftStorage,
} from './paper-book-draft';
import { emptyTripLineFields, type TripLine } from './trips';

function memoryStorage(initial: Record<string, string> = {}): DraftStorage {
  const data = new Map(Object.entries(initial));
  return {
    get length() {
      return data.size;
    },
    key(index: number) {
      return [...data.keys()][index] ?? null;
    },
    getItem(key: string) {
      return data.get(key) ?? null;
    },
    setItem(key: string, value: string) {
      data.set(key, value);
    },
    removeItem(key: string) {
      data.delete(key);
    },
  };
}

const line = (details: string): TripLine => ({
  key: 'line-1',
  date: '2026-12-25',
  driver: '01JDRIVER00000000000000001',
  start_mileage: '12000',
  end_mileage: '12040',
  details,
  use: 'official',
  job: '',
  mismatch_reason: '',
  ...emptyTripLineFields(),
  problem: null,
  idempotencyKey: 'same-key',
});

it('keeps unsaved lines separately for each user and vehicle', () => {
  const storage = memoryStorage();
  writePaperBookDraft(storage, 1, 'van', [line('Clerk draft')]);
  writePaperBookDraft(storage, 3, 'van', [line('Manager draft')]);
  writePaperBookDraft(storage, 1, 'car', [line('Other vehicle')]);

  expect(readPaperBookDraft(storage, 1, 'van')?.[0]?.details).toBe('Clerk draft');
  expect(readPaperBookDraft(storage, 3, 'van')?.[0]?.details).toBe('Manager draft');
  expect(readPaperBookDraft(storage, 1, 'car')?.[0]?.details).toBe('Other vehicle');
  expect(paperBookDraftKey(1, 'van')).not.toBe(paperBookDraftKey(3, 'van'));
});

it('clears only that user at sign-out', () => {
  const storage = memoryStorage({ other: 'keep' });
  writePaperBookDraft(storage, 1, 'van', [line('Clerk draft')]);
  writePaperBookDraft(storage, 3, 'van', [line('Manager draft')]);

  clearPaperBookDrafts(storage, 1);

  expect(readPaperBookDraft(storage, 1, 'van')).toBeNull();
  expect(readPaperBookDraft(storage, 3, 'van')?.[0]?.details).toBe('Manager draft');
  expect(storage.getItem('other')).toBe('keep');
});

it('ignores a broken draft', () => {
  const storage = memoryStorage({ [paperBookDraftKey(1, 'van')]: '{not json' });
  expect(readPaperBookDraft(storage, 1, 'van')).toBeNull();
});

it('fills empty fuel fields on an older draft', () => {
  const storage = memoryStorage({
    [paperBookDraftKey(1, 'van')]: JSON.stringify({
      lines: [
        {
          key: 'line-1',
          date: '2026-12-25',
          driver: '01JDRIVER00000000000000001',
          start_mileage: '12000',
          end_mileage: '12040',
          details: 'Old draft',
          use: 'official',
          job: '',
          mismatch_reason: '',
          problem: null,
          idempotencyKey: 'same-key',
        },
      ],
    }),
  });
  expect(readPaperBookDraft(storage, 1, 'van')?.[0]).toMatchObject({
    details: 'Old draft',
    litres: '',
    cost: '',
    fuel_mileage: '',
    method: '',
    full_tank: '',
    card_last_four: '',
    coupon_code: '',
    tripSaved: false,
  });
});
