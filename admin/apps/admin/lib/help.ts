import { existsSync, readdirSync, readFileSync } from 'node:fs';
import path from 'node:path';
import { canOpen } from './menu';
import type { StaffLanguage } from './languages';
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

export function loadHelpArticles(locale: StaffLanguage = 'en'): HelpArticle[] {
  const dir = path.join(process.cwd(), 'help-articles');

  return readdirSync(dir)
    .filter((name) => name.endsWith('.json') && name !== 'schema.json')
    .map((name) => {
      const english = JSON.parse(readFileSync(path.join(dir, name), 'utf8')) as HelpArticle;
      if (locale === 'en') return english;
      const translatedPath = path.join(dir, locale, name);
      if (!existsSync(translatedPath)) return english;
      return JSON.parse(readFileSync(translatedPath, 'utf8')) as HelpArticle;
    })
    .sort((left, right) => left.title.localeCompare(right.title));
}

export function articleById(id: string, locale: StaffLanguage = 'en'): HelpArticle | undefined {
  return loadHelpArticles(locale).find((article) => article.id === id);
}

export function articleForScreen(
  screen: string,
  locale: StaffLanguage = 'en',
): HelpArticle | undefined {
  return loadHelpArticles(locale).find((article) => article.screens.includes(screen));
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

export function visibleArticles(
  role: StaffRole | null,
  locale: StaffLanguage = 'en',
): HelpArticle[] {
  return loadHelpArticles(locale).filter((article) => canReadArticle(article, role));
}

export function searchArticles(articles: HelpArticle[], query: string): HelpArticle[] {
  const needle = query.trim().toLowerCase();
  if (needle === '') return articles;

  return articles.filter((article) =>
    `${article.title} ${article.summary} ${article.body}`.toLowerCase().includes(needle),
  );
}
