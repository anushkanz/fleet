import { cpSync, mkdirSync, readdirSync, rmSync, statSync } from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';

const here = path.dirname(fileURLToPath(import.meta.url));
const source = path.resolve(here, '../../../../docs/help');
const destination = path.resolve(here, '../help-articles');

rmSync(destination, { recursive: true, force: true });
mkdirSync(destination, { recursive: true });

function copyTree(from, to) {
  mkdirSync(to, { recursive: true });
  for (const name of readdirSync(from)) {
    const sourcePath = path.join(from, name);
    const destPath = path.join(to, name);
    if (statSync(sourcePath).isDirectory()) {
      copyTree(sourcePath, destPath);
      continue;
    }
    if (name.endsWith('.json')) {
      cpSync(sourcePath, destPath);
    }
  }
}

copyTree(source, destination);
