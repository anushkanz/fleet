import { readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { canOpen } from './menu';
import type { StaffRole } from './roles';

export type HelpArticle = {
  id: string;
  title: string;
  summary: string;
  screens: string[];
  body: string;
};

const publicScreens = new Set([
  '/sign-in',
  '/two-step',
  '/forgot-password',
  '/set-password',
  '/help',
  '/help/{id}',
]);

export function loadHelpArticles(): HelpArticle[] {
  const dir = path.join(process.cwd(), 'help-articles');

  return readdirSync(dir)
    .filter((name) => name.endsWith('.json') && name !== 'schema.json')
    .map(
      (name) =>
        JSON.parse(
          readFileSync(path.join(process.cwd(), 'help-articles', name), 'utf8'),
        ) as HelpArticle,
    )
    .sort((left, right) => left.title.localeCompare(right.title));
}

export function articleById(id: string): HelpArticle | undefined {
  return loadHelpArticles().find((article) => article.id === id);
}

export function articleForScreen(screen: string): HelpArticle | undefined {
  return loadHelpArticles().find((article) => article.screens.includes(screen));
}

export function canReadArticle(article: HelpArticle, role: StaffRole | null): boolean {
  return article.screens.some((screen) => {
    if (publicScreens.has(screen)) return true;
    if (!role) return false;
    if (screen === '/') return true;
    const href = screen.replace('/{id}', '/example').replace('{id}', 'example');
    return canOpen(role, href === '/help/example' ? '/help' : href);
  });
}

export function visibleArticles(role: StaffRole | null): HelpArticle[] {
  return loadHelpArticles().filter((article) => canReadArticle(article, role));
}

export function searchArticles(articles: HelpArticle[], query: string): HelpArticle[] {
  const needle = query.trim().toLowerCase();
  if (needle === '') return articles;

  return articles.filter((article) =>
    `${article.title} ${article.summary} ${article.body}`.toLowerCase().includes(needle),
  );
}
