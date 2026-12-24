import { NextResponse } from 'next/server';
import { readToken } from '@/lib/session';

export async function GET(request: Request, context: { params: Promise<{ kind: string }> }) {
  const token = await readToken();
  if (!token) {
    return NextResponse.redirect(new URL('/sign-in', request.url));
  }

  const { kind } = await context.params;
  const format = new URL(request.url).searchParams.get('format') === 'xlsx' ? 'xlsx' : 'csv';
  const baseUrl = process.env.API_BASE_URL ?? 'http://127.0.0.1:8000';
  const response = await fetch(`${baseUrl}/api/v1/imports/templates/${kind}?format=${format}`, {
    headers: { Authorization: `Bearer ${token}` },
    cache: 'no-store',
  });

  if (!response.ok) {
    return new NextResponse('The template could not be downloaded.', { status: response.status });
  }

  const body = await response.arrayBuffer();
  return new NextResponse(body, {
    status: 200,
    headers: {
      'Content-Type': response.headers.get('Content-Type') ?? 'application/octet-stream',
      'Content-Disposition':
        response.headers.get('Content-Disposition') ?? `attachment; filename="${kind}.${format}"`,
    },
  });
}
