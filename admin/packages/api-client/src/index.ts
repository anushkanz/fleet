/** The one error shape the API uses, plus the two problems that happen before it can answer. */
export class ApiError extends Error {
  constructor(
    readonly status: number,
    readonly code: string,
    message: string,
    readonly errors: Record<string, string[]> = {},
    readonly requestId: string | null = null,
  ) {
    super(message);
    this.name = 'ApiError';
  }
}

export type ApiOptions = {
  baseUrl: string;
  token?: string;
  /** Address of the person's browser, so sign-in limits count people and not this server. */
  clientIp?: string;
  fetch?: typeof fetch;
};

type Method = 'GET' | 'POST' | 'PATCH' | 'PUT' | 'DELETE';

function isFormData(body: unknown): body is FormData {
  return typeof FormData !== 'undefined' && body instanceof FormData;
}

/** Calls the API from the server side of the staff app. Never use it in browser code. */
export function createApi({ baseUrl, token, clientIp, fetch: send = fetch }: ApiOptions) {
  return async function api<T>(
    method: Method,
    path: string,
    body?: unknown,
    extraHeaders?: Record<string, string>,
  ): Promise<T> {
    const headers: Record<string, string> = { Accept: 'application/json', ...extraHeaders };
    if (token) headers.Authorization = `Bearer ${token}`;
    if (clientIp) headers['X-Forwarded-For'] = clientIp;
    if (body !== undefined && !isFormData(body)) headers['Content-Type'] = 'application/json';

    let response: Response;
    try {
      response = await send(`${baseUrl}/api/v1${path}`, {
        method,
        headers,
        body: body === undefined ? undefined : isFormData(body) ? body : JSON.stringify(body),
        cache: 'no-store',
        redirect: 'error',
        signal: AbortSignal.timeout(20_000),
      });
    } catch {
      throw new ApiError(503, 'unreachable', 'The system is not answering. Please try again.');
    }

    if (response.status === 204) return undefined as T;

    const requestId = response.headers.get('X-Request-Id');
    const data: unknown = await response.json().catch(() => null);
    if (data === null || typeof data !== 'object') {
      throw new ApiError(502, 'bad_response', 'Something went wrong.', {}, requestId);
    }
    if (!response.ok) {
      const e = data as { message?: string; code?: string; errors?: Record<string, string[]> };
      throw new ApiError(
        response.status,
        e.code ?? 'http_error',
        e.message ?? 'Something went wrong.',
        e.errors,
        requestId,
      );
    }
    return data as T;
  };
}

export type Api = ReturnType<typeof createApi>;

export type { components, paths } from './schema';
