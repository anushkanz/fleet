import { NextResponse } from 'next/server';
import { canOpen } from '@/lib/menu';
import { readToken, readUser } from '@/lib/session';

export async function GET(request: Request, context: { params: Promise<{ id: string }> }) {
  const user = await readUser();
  const token = await readToken();
  if (!user || !token) {
    return NextResponse.redirect(new URL('/sign-in', request.url));
  }
  if (!canOpen(user.role, '/reports')) {
    return new NextResponse('Not found.', { status: 404 });
  }

  const { id } = await context.params;
  const baseUrl = process.env.API_BASE_URL ?? 'http://127.0.0.1:8100';
  const response = await fetch(`${baseUrl}/api/v1/reports/exports/${id}/file`, {
    headers: { Authorization: `Bearer ${token}` },
    cache: 'no-store',
  });

  if (!response.ok) {
    return new NextResponse('The export could not be downloaded.', { status: response.status });
  }

  return new NextResponse(await response.arrayBuffer(), {
    status: 200,
    headers: {
      'Content-Type': response.headers.get('Content-Type') ?? 'application/octet-stream',
      'Content-Disposition':
        response.headers.get('Content-Disposition') ?? 'attachment; filename="report-export"',
    },
  });
}
