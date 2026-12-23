import { expect, it } from 'vitest';
import config from '../next.config';

it('sends noindex and the other private headers with every address', async () => {
  const rules = await config.headers!();
  expect(rules).toHaveLength(1);
  expect(rules[0]!.source).toBe('/:path*');
  expect(rules[0]!.headers).toContainEqual({
    key: 'X-Robots-Tag',
    value: 'noindex, nofollow, noarchive',
  });
  expect(rules[0]!.headers.map((h) => h.key)).toContain('Content-Security-Policy');
});
