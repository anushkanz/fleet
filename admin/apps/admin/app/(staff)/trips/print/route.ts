import { NextResponse } from 'next/server';
import { canOpen } from '@/lib/menu';
import { readToken, readUser } from '@/lib/session';

export async function GET(request: Request) {
  const user = await readUser();
  const token = await readToken();
  if (!user || !token) {
    return NextResponse.redirect(new URL('/sign-in', request.url));
  }
  if (!canOpen(user.role, '/trips')) {
    return new NextResponse('Not found.', { status: 404 });
  }

  const url = new URL(request.url);
  const query = new URLSearchParams({
    vehicle: url.searchParams.get('vehicle') ?? '',
    from: url.searchParams.get('from') ?? '',
    to: url.searchParams.get('to') ?? '',
  });
  const baseUrl = process.env.API_BASE_URL ?? 'http://127.0.0.1:8100';
  const response = await fetch(`${baseUrl}/api/v1/trips/print?${query.toString()}`, {
    headers: { Authorization: `Bearer ${token}` },
    cache: 'no-store',
  });

  if (!response.ok) {
    return new NextResponse('The paper book could not be printed.', { status: response.status });
  }

  return new NextResponse(await response.arrayBuffer(), {
    status: 200,
    headers: {
      'Content-Type': 'application/pdf',
      'Content-Disposition':
        response.headers.get('Content-Disposition') ?? 'attachment; filename="paper-book.pdf"',
    },
  });
}
