import config from '@fleet/config/eslint';

const adminConfig = [
  ...config,
  { ignores: ['playwright-report/**', 'test-results/**', 'help-articles/**'] },
  {
    files: ['lib/paper-book-draft.ts'],
    rules: { 'no-restricted-globals': 'off' },
  },
];

export default adminConfig;
