import { cpSync, mkdirSync, readdirSync, rmSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const source = path.resolve(here, '../../../../docs/help');
const destination = path.resolve(here, '../help-articles');

rmSync(destination, { recursive: true, force: true });
mkdirSync(destination, { recursive: true });

for (const name of readdirSync(source)) {
  if (name.endsWith('.json')) {
    cpSync(path.join(source, name), path.join(destination, name));
  }
}
