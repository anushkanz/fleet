export const staffLanguages = ['en', 'si', 'ta'] as const;

export type StaffLanguage = (typeof staffLanguages)[number];

export function isStaffLanguage(value: string): value is StaffLanguage {
  return (staffLanguages as readonly string[]).includes(value);
}

export function languageLabel(language: StaffLanguage): string {
  return {
    en: 'English',
    si: 'Sinhala',
    ta: 'Tamil',
  }[language];
}
