import { expect, it } from 'vitest';
import { translate } from './translate';

const catalogs = {
  si: { Home: 'මුල් පිටුව' },
  ta: { Home: 'முகப்பு' },
};

it('returns English as the source and uses catalogs or overrides for Sinhala and Tamil', () => {
  expect(translate('en', 'Home', catalogs)).toBe('Home');
  expect(translate('si', 'Home', catalogs)).toBe('මුල් පිටුව');
  expect(translate('ta', 'Home', catalogs)).toBe('முகப்பு');
  expect(translate('si', 'Home', catalogs, { Home: 'ගෙදර' })).toBe('ගෙදර');
  expect(translate('si', 'Missing', catalogs)).toBe('Missing');
});
