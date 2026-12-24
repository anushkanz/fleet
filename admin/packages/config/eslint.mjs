import next from 'eslint-config-next/core-web-vitals';
import typescript from 'eslint-config-next/typescript';

const config = [
  ...next,
  ...typescript,
  { ignores: ['.next/**', 'next-env.d.ts', 'src/schema.ts'] },
  {
    rules: {
      // The session token must never reach storage that any script can read. Unsaved paper book lines use one allowed helper.
      'no-restricted-globals': [
        'error',
        { name: 'localStorage', message: 'Use the httpOnly cookie on the server.' },
        { name: 'sessionStorage', message: 'Use the httpOnly cookie on the server.' },
      ],
    },
  },
];

export default config;
