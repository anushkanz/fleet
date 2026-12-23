import http from 'node:http';

const users = {
  'clerk@example.test': {
    id: 1,
    name: 'Casey Clerk',
    email: 'clerk@example.test',
    roles: ['clerk'],
    twoStep: false,
  },
  'admin@example.test': {
    id: 2,
    name: 'Ada Admin',
    email: 'admin@example.test',
    roles: ['administrator'],
    twoStep: true,
  },
  'senior@example.test': {
    id: 3,
    name: 'Sam Senior',
    email: 'senior@example.test',
    roles: ['senior_manager'],
    twoStep: true,
  },
};

function json(res, status, body) {
  res.writeHead(status, {
    'Content-Type': 'application/json',
    'X-Request-Id': '01JABCDEFGHJKMNPQRSTVWXYZ0',
  });
  res.end(JSON.stringify(body));
}

function readBody(req) {
  return new Promise((resolve) => {
    const chunks = [];
    req.on('data', (chunk) => chunks.push(chunk));
    req.on('end', () => {
      const raw = Buffer.concat(chunks).toString('utf8');
      resolve(raw ? JSON.parse(raw) : {});
    });
  });
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url ?? '/', 'http://127.0.0.1');
  const path = url.pathname.replace(/^\/api\/v1/, '');
  const body = req.method === 'POST' ? await readBody(req) : {};

  if (req.method === 'GET' && path === '/health') {
    return json(res, 200, { status: 'ok', checks: { database: 'ok', redis: 'ok' } });
  }

  if (req.method === 'POST' && path === '/sign-in') {
    const user = users[String(body.email ?? '').toLowerCase()];
    if (!user || body.password !== 'password') {
      return json(res, 422, {
        message: 'These credentials do not match our records.',
        code: 'validation_failed',
        errors: { email: ['These credentials do not match our records.'] },
      });
    }
    if (user.twoStep) {
      return json(res, 200, {
        status: 'two_factor_setup_required',
        setup_token: 'setup-token',
        secret: 'JBSWY3DPEHPK3PXP',
        otpauth_url: 'otpauth://totp/Fleet:admin@example.test?secret=JBSWY3DPEHPK3PXP',
      });
    }
    return json(res, 200, {
      status: 'authenticated',
      token: 'clerk-token',
      token_type: 'Bearer',
      user: { id: user.id, name: user.name, email: user.email, roles: user.roles },
    });
  }

  if (req.method === 'POST' && (path === '/two-step/setup' || path === '/two-step')) {
    if (body.code !== '123456') {
      return json(res, 422, {
        message: 'The two-step code is not valid.',
        code: 'validation_failed',
        errors: { code: ['The two-step code is not valid.'] },
      });
    }
    const user =
      path === '/two-step/setup' ? users['admin@example.test'] : users['admin@example.test'];
    return json(res, 200, {
      status: 'authenticated',
      token: 'admin-token',
      token_type: 'Bearer',
      user: { id: user.id, name: user.name, email: user.email, roles: user.roles },
    });
  }

  if (req.method === 'POST' && path === '/forgot-password') {
    return json(res, 200, {
      message: 'If that email is in the system, a password link has been sent.',
    });
  }

  if (req.method === 'POST' && path === '/set-password') {
    if (body.token !== 'valid-token') {
      return json(res, 422, {
        message: 'This password link is invalid or has expired.',
        code: 'validation_failed',
        errors: { token: ['This password link is invalid or has expired.'] },
      });
    }
    return json(res, 200, { message: 'Password set.' });
  }

  if (req.method === 'POST' && path === '/sign-out') {
    return json(res, 200, { message: 'Signed out.' });
  }

  json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
});

server.listen(8010, '127.0.0.1');
