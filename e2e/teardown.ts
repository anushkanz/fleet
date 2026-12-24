import { execFileSync } from 'node:child_process';
import path from 'node:path';

export default function teardown() {
  execFileSync('bash', [path.resolve(import.meta.dirname, '../scripts/e2e-setup.sh'), '--stop'], {
    stdio: 'inherit',
  });
}
