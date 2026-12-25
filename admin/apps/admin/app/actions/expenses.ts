'use server';

import { ApiError } from '@fleet/api-client';
import { revalidatePath } from 'next/cache';
import { redirect } from 'next/navigation';
import { uploadFileAction } from '@/app/actions/files';
import { staffApi } from '@/lib/api';
import { costCentsFromRupees } from '@/lib/fuel';
import type { Expense, Invoice } from '@/lib/expenses';

function messageFrom(error: unknown): string {
  if (error instanceof ApiError) return error.message;
  return 'Something went wrong.';
}

function linesFrom(
  form: FormData,
): { vehicle: string; category: string; description: string; amount: number }[] | string {
  const vehicles = form.getAll('line_vehicle').map(String);
  const categories = form.getAll('line_category').map(String);
  const descriptions = form.getAll('line_description').map(String);
  const amounts = form.getAll('line_amount').map(String);
  if (vehicles.length === 0) return 'Add at least one line.';

  const lines = [];
  for (let index = 0; index < vehicles.length; index++) {
    const amount = costCentsFromRupees(amounts[index] ?? '');
    if (amount === null || amount < 1) return 'Enter each line amount in LKR.';
    lines.push({
      vehicle: vehicles[index] ?? '',
      category: categories[index] ?? '',
      description: descriptions[index] ?? '',
      amount,
    });
  }
  return lines;
}

export async function createExpenseAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const amount = costCentsFromRupees(String(form.get('amount') ?? ''));
  if (amount === null || amount < 1) return 'Enter the amount in LKR.';

  try {
    const api = await staffApi();
    await api<{ expense: Expense }>('POST', '/expenses', {
      date: String(form.get('date') ?? ''),
      vehicle: String(form.get('vehicle') ?? ''),
      category: String(form.get('category') ?? ''),
      description: String(form.get('description') ?? ''),
      amount,
      supplier: String(form.get('supplier') ?? ''),
      reason: String(form.get('reason') ?? '').trim() || null,
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }

  revalidatePath('/expenses');
  redirect('/expenses?done=expense');
}

export async function createInvoiceAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const uploaded = await uploadFileAction(form);
  if (typeof uploaded === 'string') return uploaded;
  const lines = linesFrom(form);
  if (typeof lines === 'string') return lines;
  const total = lines.reduce((sum, line) => sum + line.amount, 0);

  try {
    const api = await staffApi();
    await api<{ invoice: Invoice }>('POST', '/invoices', {
      supplier: String(form.get('supplier') ?? ''),
      number: String(form.get('number') ?? ''),
      date: String(form.get('date') ?? ''),
      total,
      file: uploaded.id,
      lines,
      reason: String(form.get('reason') ?? '').trim() || null,
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }

  revalidatePath('/invoices');
  revalidatePath('/expenses');
  redirect('/invoices?done=invoice');
}

export async function attachInvoiceAction(
  _prev: string | null,
  form: FormData,
): Promise<string | null> {
  const uploaded = await uploadFileAction(form);
  if (typeof uploaded === 'string') return uploaded;
  const expenses = form.getAll('expense').map(String).filter(Boolean);
  if (expenses.length === 0) return 'Choose at least one expense that is missing an invoice.';

  const api = await staffApi();
  const { expenses: current } = await api<{ expenses: Expense[] }>('GET', '/expenses');
  const chosen = current.filter((expense) => expenses.includes(expense.id));
  const total = chosen.reduce((sum, expense) => sum + expense.amount, 0);
  const supplier = chosen[0]?.supplier.id;
  if (!supplier || chosen.some((expense) => expense.supplier.id !== supplier)) {
    return 'Choose expenses that use the same supplier.';
  }

  try {
    await api<{ invoice: Invoice }>('POST', '/invoices', {
      supplier,
      number: String(form.get('number') ?? ''),
      date: String(form.get('date') ?? ''),
      total,
      file: uploaded.id,
      expenses,
      reason: String(form.get('reason') ?? '').trim() || null,
    });
  } catch (error) {
    if (error instanceof ApiError) return messageFrom(error);
    throw error;
  }

  revalidatePath('/invoices');
  revalidatePath('/expenses');
  redirect('/expenses?done=invoice');
}

export async function reviewExpenseAction(id: string): Promise<string | null> {
  try {
    const api = await staffApi();
    await api('POST', `/expenses/${id}/review`);
  } catch (error) {
    if (error instanceof ApiError) return error.message;
    throw error;
  }
  revalidatePath('/expenses');
  revalidatePath(`/expenses/${id}`);
  redirect(`/expenses/${id}?done=reviewed`);
}
