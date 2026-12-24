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
};

export type Expense = {
  id: string;
  date: string;
  vehicle: { id: string; registration_number: string };
  category: NamedRef;
  supplier: NamedRef;
  description: string;
  amount: number;
  invoice: { id: string; number: string } | null;
  invoice_missing: boolean;
  cancelled: boolean;
  cancellation_reason: string | null;
  reviewed: boolean;
};

export function missingInvoices(expenses: Expense[]): Expense[] {
  return expenses.filter((expense) => expense.invoice_missing && !expense.cancelled);
}
