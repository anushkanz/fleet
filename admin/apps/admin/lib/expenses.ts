export type NamedRef = {
  id: string;
  name: string;
};

export type InvoiceLine = {
  id: string;
  vehicle: { id: string; registration_number: string };
  category: NamedRef;
  description: string;
  amount: number;
  reviewed?: boolean;
  needs_review?: boolean;
  needs_second_review?: boolean;
  same_person?: boolean;
};

export type Invoice = {
  id: string;
  supplier: NamedRef;
  number: string;
  date: string;
  total: number;
  file: { id: string; original_name: string };
  lines: InvoiceLine[];
  warnings: string[];
  cancelled: boolean;
  cancellation_reason: string | null;
  reviewed: boolean;
  same_person?: boolean;
};

export type Expense = {
  id: string;
  date: string;
  vehicle: { id: string; registration_number: string };
  category: NamedRef;
  supplier: NamedRef;
  description: string;
  amount: number;
  invoice: {
    id: string;
    number: string;
    file?: { id: string; original_name: string } | null;
  } | null;
  invoice_missing: boolean;
  cancelled: boolean;
  cancellation_reason: string | null;
  reviewed: boolean;
  needs_review?: boolean;
  needs_second_review?: boolean;
  second_reviewed?: boolean;
  entered_by?: NamedRef | null;
  reviewed_by?: NamedRef | null;
  second_reviewed_by?: NamedRef | null;
  same_person?: boolean;
};

export function missingInvoices(expenses: Expense[]): Expense[] {
  return expenses.filter((expense) => expense.invoice_missing && !expense.cancelled);
}

export function expensesPath(samePerson: boolean): string {
  return samePerson ? '/expenses?same_person=1' : '/expenses';
}

export function invoicesPath(samePerson: boolean): string {
  return samePerson ? '/invoices?same_person=1' : '/invoices';
}
