export const listNames = [
  { slug: 'vehicle-types', label: 'Vehicle types' },
  { slug: 'vehicle-groups', label: 'Vehicle groups' },
  { slug: 'fuel-types', label: 'Fuel types' },
  { slug: 'expense-categories', label: 'Expense categories' },
  { slug: 'suppliers', label: 'Suppliers' },
  { slug: 'garages', label: 'Garages' },
] as const;

export type ListSlug = (typeof listNames)[number]['slug'];

export type ListItem = {
  id: string;
  list: ListSlug;
  name: string;
  active: boolean;
};

export type Settings = {
  reminder_days: number[];
  daily_email_time: string | null;
  second_review: boolean;
};

export function isListSlug(value: string): value is ListSlug {
  return listNames.some((item) => item.slug === value);
}

export function listLabel(slug: ListSlug): string {
  return listNames.find((item) => item.slug === slug)?.label ?? slug;
}
