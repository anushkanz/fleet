import type { Metadata } from 'next';
import type { ReactNode } from 'react';
import { I18nProvider } from './i18n-provider';
import { currentLanguage, loadCatalogs, loadOverrides } from '@/lib/i18n';
import './globals.css';

export const metadata: Metadata = {
  title: { default: 'Fleet', template: '%s | Fleet' },
  robots: { index: false, follow: false, noarchive: true },
};

export default async function RootLayout({ children }: { children: ReactNode }) {
  const locale = await currentLanguage();
  const catalogs = loadCatalogs();
  const overrides = await loadOverrides(locale);

  return (
    <html lang={locale}>
      <body>
        <I18nProvider locale={locale} catalogs={catalogs} overrides={overrides}>
          {children}
        </I18nProvider>
      </body>
    </html>
  );
}
