import http from 'node:http';

const accounts = {
  'clerk@example.test': {
    id: '01JCLERK000000000000000000',
    name: 'Casey Clerk',
    email: 'clerk@example.test',
    roles: ['clerk'],
    twoStep: false,
  },
  'admin@example.test': {
    id: '01JADMIN000000000000000000',
    name: 'Ada Admin',
    email: 'admin@example.test',
    roles: ['administrator'],
    twoStep: true,
  },
  'senior@example.test': {
    id: '01JSENIOR00000000000000000',
    name: 'Sam Senior',
    email: 'senior@example.test',
    roles: ['senior_manager'],
    twoStep: true,
  },
};

let users = [
  {
    id: '01JADMIN000000000000000000',
    name: 'Ada Admin',
    email: 'admin@example.test',
    role: 'administrator',
    deactivated: false,
    two_factor_enabled: true,
    invitation_pending: false,
  },
  {
    id: '01JCLERK000000000000000000',
    name: 'Casey Clerk',
    email: 'clerk@example.test',
    role: 'clerk',
    deactivated: false,
    two_factor_enabled: false,
    invitation_pending: false,
  },
];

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

function tokenOf(req) {
  const header = req.headers.authorization ?? '';
  return header.startsWith('Bearer ') ? header.slice(7) : '';
}

function canManageUsers(token) {
  return token === 'admin-token';
}

function findUser(id) {
  return users.find((user) => user.id === id);
}

function isAdministratorRole(role) {
  return role === 'administrator' || role === 'super_admin';
}

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url ?? '/', 'http://127.0.0.1');
  const path = url.pathname.replace(/^\/api\/v1/, '');
  const body = req.method === 'POST' || req.method === 'PATCH' ? await readBody(req) : {};
  const token = tokenOf(req);

  if (req.method === 'GET' && path === '/health') {
    return json(res, 200, { status: 'ok', checks: { database: 'ok', redis: 'ok' } });
  }

  if (req.method === 'POST' && path === '/sign-in') {
    const user = accounts[String(body.email ?? '').toLowerCase()];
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
      user: { id: 1, name: user.name, email: user.email, roles: user.roles },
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
    const user = accounts['admin@example.test'];
    return json(res, 200, {
      status: 'authenticated',
      token: 'admin-token',
      token_type: 'Bearer',
      user: { id: 2, name: user.name, email: user.email, roles: user.roles },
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

  if (path === '/users' || path.startsWith('/users/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canManageUsers(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
  }

  if (req.method === 'GET' && path === '/users') {
    return json(res, 200, { users });
  }

  if (req.method === 'POST' && path === '/users') {
    if (isAdministratorRole(body.role)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    const created = {
      id: `01JNEW${String(users.length).padStart(20, '0')}`,
      name: String(body.name ?? ''),
      email: String(body.email ?? ''),
      role: String(body.role ?? 'clerk'),
      deactivated: false,
      two_factor_enabled: false,
      invitation_pending: true,
    };
    users = [...users, created];
    return json(res, 201, { user: created });
  }

  const userMatch = path.match(
    /^\/users\/([^/]+)(?:\/(deactivate|reactivate|resend-invitation))?$/,
  );
  if (userMatch) {
    const user = findUser(userMatch[1]);
    if (!user) {
      return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
    }
    if (isAdministratorRole(user.role) && userMatch[2]) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && !userMatch[2]) {
      return json(res, 200, { user });
    }
    if (req.method === 'PATCH' && !userMatch[2]) {
      if (isAdministratorRole(user.role) || isAdministratorRole(body.role)) {
        return json(res, 403, {
          message: 'This action is unauthorized.',
          code: 'forbidden',
          errors: {},
        });
      }
      user.name = String(body.name ?? user.name);
      user.email = String(body.email ?? user.email);
      user.role = String(body.role ?? user.role);
      return json(res, 200, { user });
    }
    if (req.method === 'POST' && userMatch[2] === 'deactivate') {
      user.deactivated = true;
      return json(res, 200, { user });
    }
    if (req.method === 'POST' && userMatch[2] === 'reactivate') {
      user.deactivated = false;
      return json(res, 200, { user });
    }
    if (req.method === 'POST' && userMatch[2] === 'resend-invitation') {
      return json(res, 200, { user });
    }
  }

  json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
});

server.listen(8010, '127.0.0.1');
