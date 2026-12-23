import config from '@fleet/config/eslint';

const adminConfig = [
  ...config,
  { ignores: ['playwright-report/**', 'test-results/**', 'help-articles/**'] },
];

export default adminConfig;
