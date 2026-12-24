import { expect, it } from 'vitest';
import { sendTripLineOnceMore } from './save-trip-line';
import type { Trip } from './trips';

const trip = { id: 'trip-1' } as Trip;

it('sends a dropped save again once and keeps a later success', async () => {
  let calls = 0;
  const result = await sendTripLineOnceMore(async () => {
    calls += 1;
    if (calls === 1) {
      return {
        ok: false,
        retryable: true,
        message: 'The system is not answering. Please try again.',
        errors: {},
      };
    }
    return { ok: true, trip };
  });

  expect(calls).toBe(2);
  expect(result).toEqual({ ok: true, trip });
});

it('does not send a problem line again', async () => {
  let calls = 0;
  const result = await sendTripLineOnceMore(async () => {
    calls += 1;
    return {
      ok: false,
      retryable: false,
      message: 'Fill every field on this line.',
      errors: { details: ['Fill every field on this line.'] },
    };
  });

  expect(calls).toBe(1);
  expect(result.ok).toBe(false);
});

it('sends again once when the first call throws, then stops', async () => {
  let calls = 0;
  const result = await sendTripLineOnceMore(async () => {
    calls += 1;
    throw new Error('offline');
  });

  expect(calls).toBe(2);
  expect(result).toMatchObject({
    ok: false,
    message: 'The system is not answering. Please try again.',
  });
});
