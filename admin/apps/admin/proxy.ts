import { NextResponse } from 'next/server';
import type { NextRequest } from 'next/server';
import { startPath } from './lib/home';
import { TOKEN_COOKIE, USER_COOKIE } from './lib/session';

const publicPaths = ['/sign-in', '/two-step', '/forgot-password', '/set-password', '/help'];

export function proxy(request: NextRequest) {
  const { pathname } = request.nextUrl;
  const signedIn = Boolean(request.cookies.get(TOKEN_COOKIE)?.value);
  const isPublic = publicPaths.some((path) => pathname === path || pathname.startsWith(`${path}/`));

  if (!signedIn && !isPublic) {
    return NextResponse.redirect(new URL('/sign-in', request.url));
  }

  if (signedIn && (pathname === '/sign-in' || pathname === '/forgot-password')) {
    let role = '';
    try {
      role =
        (JSON.parse(request.cookies.get(USER_COOKIE)?.value ?? '{}') as { role?: string }).role ??
        '';
    } catch {
      role = '';
    }
    return NextResponse.redirect(new URL(startPath(role), request.url));
  }

  return NextResponse.next();
}

export const config = {
  matcher: ['/((?!_next/static|_next/image|favicon.ico).*)'],
};
