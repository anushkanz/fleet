import { readFileSync } from 'node:fs';
import { expect, it, vi } from 'vitest';
import { ApiError, createApi } from './index';
import type { paths } from './schema';

const answer = (body: string, init?: ResponseInit) => vi.fn(async () => new Response(body, init));

it('sends the token, the body and the browser address', async () => {
  const fetch = answer('{"id":"1"}');
  const api = createApi({ baseUrl: 'http://api', token: 't', clientIp: '203.0.113.9', fetch });

  expect(await api('POST', '/vehicles', { name: 'Van' })).toEqual({ id: '1' });
  expect(fetch).toHaveBeenCalledWith(
    'http://api/api/v1/vehicles',
    expect.objectContaining({
      method: 'POST',
      body: '{"name":"Van"}',
      headers: expect.objectContaining({
        Authorization: 'Bearer t',
        'X-Forwarded-For': '203.0.113.9',
      }),
    }),
  );
});

it('sends extra headers such as an Idempotency-Key', async () => {
  const fetch = answer('{"trip":{"id":"1"}}', { status: 201 });
  const api = createApi({ baseUrl: 'http://api', token: 't', fetch });

  expect(
    await api('POST', '/trips', { details: 'Office run' }, { 'Idempotency-Key': 'trip-1' }),
  ).toEqual({ trip: { id: '1' } });
  expect(fetch).toHaveBeenCalledWith(
    'http://api/api/v1/trips',
    expect.objectContaining({
      headers: expect.objectContaining({ 'Idempotency-Key': 'trip-1' }),
    }),
  );
});

it('sends a file as form data without forcing JSON', async () => {
  const fetch = answer('{"file":{"id":"1"}}', { status: 201 });
  const api = createApi({ baseUrl: 'http://api', token: 't', fetch });
  const form = new FormData();
  form.set('file', new Blob(['%PDF'], { type: 'application/pdf' }), 'invoice.pdf');

  expect(await api('POST', '/files', form)).toEqual({ file: { id: '1' } });
  expect(fetch).toHaveBeenCalledWith(
    'http://api/api/v1/files',
    expect.objectContaining({
      method: 'POST',
      body: form,
      headers: expect.not.objectContaining({ 'Content-Type': 'application/json' }),
    }),
  );
});

it('keeps the field errors and the request id', async () => {
  const fetch = answer(
    '{"message":"Check the form","code":"validation_failed","errors":{"email":["Required"]}}',
    { status: 422, headers: { 'X-Request-Id': 'abc' } },
  );
  const error = await createApi({ baseUrl: '', fetch })('POST', '/x').catch((e) => e);

  expect(error).toBeInstanceOf(ApiError);
  expect(error).toMatchObject({
    status: 422,
    code: 'validation_failed',
    errors: { email: ['Required'] },
    requestId: 'abc',
  });
});

it('gives a plain message when the API is down or answers with something else', async () => {
  const down = vi.fn(async () => {
    throw new TypeError('connect ECONNREFUSED 127.0.0.1:8181');
  });
  await expect(createApi({ baseUrl: '', fetch: down })('GET', '/x')).rejects.toMatchObject({
    code: 'unreachable',
    message: expect.not.stringContaining('127.0.0.1'),
  });
  await expect(
    createApi({ baseUrl: '', fetch: answer('<html>', { status: 200 }) })('GET', '/x'),
  ).rejects.toMatchObject({ code: 'bad_response' });
});

it('accepts an empty answer', async () => {
  const fetch = vi.fn(async () => new Response(null, { status: 204 }));
  expect(await createApi({ baseUrl: '', fetch })('DELETE', '/x')).toBeUndefined();
});

it('exports types generated from the OpenAPI document', () => {
  const document = JSON.parse(
    readFileSync(new URL('../../../../docs/04-api/openapi.json', import.meta.url), 'utf8'),
  ) as {
    paths: Record<string, unknown>;
  };

  expect(Object.keys(document.paths)).toEqual(
    expect.arrayContaining(['/health', '/sign-in', '/users', '/history', '/failed-jobs']),
  );

  type Health = paths['/health']['get']['responses'][200]['content']['application/json'];
  const health: Health = { status: 'ok', checks: { database: 'ok', redis: 'ok', scheduler: 'ok' } };
  expect(health.status).toBe('ok');
});
