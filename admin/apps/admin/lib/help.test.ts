import { expect, it } from 'vitest';
import {
  articleForScreen,
  canReadArticle,
  loadHelpArticles,
  searchArticles,
  visibleArticles,
} from './help';

it('loads every help article from docs/help', () => {
  const articles = loadHelpArticles();

  expect(articles.map((article) => article.id)).toEqual(
    expect.arrayContaining(['users', 'lists', 'settings', 'sign-in', 'help']),
  );
  expect(articleForScreen('/users/new')?.id).toBe('users');
  expect(articleForScreen('/settings')?.id).toBe('settings');
  expect(articleForScreen('/vehicles/new')?.id).toBe('vehicles');
  expect(articleForScreen('/jobs/new')?.id).toBe('jobs');
  expect(articleForScreen('/trips')?.id).toBe('trips');
  expect(articleForScreen('/trips/{id}')?.id).toBe('trips');
  expect(articleForScreen('/fuel')?.id).toBe('fuel');
  expect(articleForScreen('/expenses/{id}')?.id).toBe('expenses');
  expect(articleForScreen('/repairs')?.id).toBe('repairs');
  expect(articleForScreen('/repairs/{id}')?.id).toBe('repairs');
  expect(articleForScreen('/services')?.id).toBe('services');
  expect(articleForScreen('/services/{id}')?.id).toBe('services');
  expect(articleForScreen('/tyres')?.id).toBe('tyres');
  expect(articleForScreen('/tyres/{id}')?.id).toBe('tyres');
  expect(articleForScreen('/months')?.id).toBe('months');
  expect(articleForScreen('/reports')?.id).toBe('reports');
  expect(articleForScreen('/reports/vehicles/{id}')?.id).toBe('reports');
  expect(articleForScreen('/')?.id).toBe('home');
  expect(articleForScreen('/translations')?.id).toBe('translations');
  expect(articleForScreen('/account')?.id).toBe('account');
});

it('loads Sinhala and Tamil help articles', () => {
  expect(articleForScreen('/', 'si')?.title).toBe('මුල් පිටුව');
  expect(articleForScreen('/translations', 'ta')?.title).toBe('மொழிபெயர்ப்புகள்');
});

it('searches titles, summaries and bodies', () => {
  const articles = loadHelpArticles();

  expect(searchArticles(articles, 'authenticator').map((article) => article.id)).toEqual([
    'two-step',
  ]);
  expect(searchArticles(articles, 'no-such-help-text')).toEqual([]);
});

it('hides articles for screens a role cannot open', () => {
  const users = loadHelpArticles().find((article) => article.id === 'users');
  const signIn = loadHelpArticles().find((article) => article.id === 'sign-in');

  expect(users).toBeDefined();
  expect(signIn).toBeDefined();
  expect(canReadArticle(users!, 'clerk')).toBe(false);
  expect(canReadArticle(users!, 'administrator')).toBe(true);
  expect(canReadArticle(signIn!, null)).toBe(true);
  expect(visibleArticles('clerk').some((article) => article.id === 'users')).toBe(false);
  expect(
    visibleArticles(null).every((article) =>
      article.screens.every(
        (screen) =>
          screen.startsWith('/sign-in') ||
          screen.startsWith('/two-step') ||
          screen.startsWith('/forgot-password') ||
          screen.startsWith('/set-password') ||
          screen.startsWith('/help'),
      ),
    ),
  ).toBe(true);
});
