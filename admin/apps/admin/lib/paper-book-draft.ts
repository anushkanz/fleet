import { emptyTripLineFields, type TripLine } from './trips';

export const PAPER_BOOK_DRAFT_PREFIX = 'fleet.paper-book.';

export type DraftStorage = {
  getItem(key: string): string | null;
  setItem(key: string, value: string): void;
  removeItem(key: string): void;
  key(index: number): string | null;
  readonly length: number;
};

export function paperBookDraftKey(userId: number, vehicleId: string): string {
  return `${PAPER_BOOK_DRAFT_PREFIX}${userId}.${vehicleId}`;
}

export function readPaperBookDraft(
  storage: DraftStorage,
  userId: number,
  vehicleId: string,
): TripLine[] | null {
  const raw = storage.getItem(paperBookDraftKey(userId, vehicleId));
  if (!raw) return null;
  try {
    const parsed = JSON.parse(raw) as { lines?: unknown };
    if (!Array.isArray(parsed.lines)) return null;
    const lines = parsed.lines.filter(isTripLine).map(normaliseTripLine);
    return lines.length > 0 ? lines : null;
  } catch {
    return null;
  }
}

export function writePaperBookDraft(
  storage: DraftStorage,
  userId: number,
  vehicleId: string,
  lines: TripLine[],
): void {
  storage.setItem(paperBookDraftKey(userId, vehicleId), JSON.stringify({ lines }));
}

export function clearPaperBookDrafts(storage: DraftStorage, userId: number): void {
  const prefix = `${PAPER_BOOK_DRAFT_PREFIX}${userId}.`;
  const keys: string[] = [];
  for (let index = 0; index < storage.length; index += 1) {
    const key = storage.key(index);
    if (key?.startsWith(prefix)) keys.push(key);
  }
  for (const key of keys) storage.removeItem(key);
}

export function browserDraftStorage(): DraftStorage {
  return localStorage;
}

function isTripLine(value: unknown): value is TripLine {
  if (!value || typeof value !== 'object') return false;
  const line = value as Partial<TripLine>;
  return (
    typeof line.key === 'string' &&
    typeof line.date === 'string' &&
    typeof line.driver === 'string' &&
    typeof line.start_mileage === 'string' &&
    typeof line.end_mileage === 'string' &&
    typeof line.details === 'string' &&
    (line.use === 'official' || line.use === 'private') &&
    typeof line.job === 'string' &&
    typeof line.mismatch_reason === 'string' &&
    (line.problem === null || typeof line.problem === 'string') &&
    typeof line.idempotencyKey === 'string'
  );
}

function normaliseTripLine(line: TripLine): TripLine {
  const empty = emptyTripLineFields();
  return {
    ...line,
    litres: typeof line.litres === 'string' ? line.litres : empty.litres,
    cost: typeof line.cost === 'string' ? line.cost : empty.cost,
    fuel_mileage: typeof line.fuel_mileage === 'string' ? line.fuel_mileage : empty.fuel_mileage,
    method: typeof line.method === 'string' ? line.method : empty.method,
    full_tank: typeof line.full_tank === 'string' ? line.full_tank : empty.full_tank,
    card_last_four:
      typeof line.card_last_four === 'string' ? line.card_last_four : empty.card_last_four,
    coupon_code: typeof line.coupon_code === 'string' ? line.coupon_code : empty.coupon_code,
    supplier: typeof line.supplier === 'string' ? line.supplier : empty.supplier,
    supplier_name:
      typeof line.supplier_name === 'string' ? line.supplier_name : empty.supplier_name,
    tripSaved: line.tripSaved === true,
  };
}
