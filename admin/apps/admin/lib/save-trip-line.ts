import type { TripLineResult } from '@/app/actions/trips';

export async function sendTripLineOnceMore(
  send: () => Promise<TripLineResult>,
): Promise<TripLineResult> {
  try {
    const first = await send();
    if (first.ok || !first.retryable) return first;
  } catch {
    // The browser lost the staff server. Send the same line once more.
  }
  try {
    return await send();
  } catch {
    return {
      ok: false,
      retryable: true,
      message: 'The system is not answering. Please try again.',
      errors: {},
    };
  }
}
