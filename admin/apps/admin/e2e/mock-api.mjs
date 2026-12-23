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

const lists = {
  'vehicle-types': [],
  'vehicle-groups': [],
  'fuel-types': [],
  'expense-categories': [],
  suppliers: [],
  garages: [],
};

let settings = {
  reminder_days: [],
  daily_email_time: null,
  second_review: false,
};

const server = http.createServer(async (req, res) => {
  const url = new URL(req.url ?? '/', 'http://127.0.0.1');
  const path = url.pathname.replace(/^\/api\/v1/, '');
  const body =
    req.method === 'POST' || req.method === 'PATCH' || req.method === 'PUT'
      ? await readBody(req)
      : {};
  const token = tokenOf(req);

  if (req.method === 'GET' && path === '/health') {
    return json(res, 200, {
      status: 'ok',
      checks: { database: 'ok', redis: 'ok', scheduler: 'ok' },
    });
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

  if (path === '/settings' || path.startsWith('/lists/')) {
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

  if (req.method === 'GET' && path === '/settings') {
    return json(res, 200, { settings });
  }

  if (req.method === 'PUT' && path === '/settings') {
    settings = {
      reminder_days: Array.isArray(body.reminder_days) ? body.reminder_days : [],
      daily_email_time: body.daily_email_time ?? null,
      second_review: Boolean(body.second_review),
    };
    return json(res, 200, { settings });
  }

  const listMatch = path.match(/^\/lists\/([^/]+)(?:\/([^/]+)(?:\/(switch-off|switch-on))?)?$/);
  if (listMatch && lists[listMatch[1]]) {
    const items = lists[listMatch[1]];
    if (req.method === 'GET' && !listMatch[2]) {
      return json(res, 200, { items });
    }
    if (req.method === 'POST' && !listMatch[2]) {
      const item = {
        id: `01JLIST${String(items.length).padStart(19, '0')}`,
        list: listMatch[1],
        name: String(body.name ?? ''),
        active: true,
      };
      items.push(item);
      return json(res, 201, { item });
    }
    const item = items.find((entry) => entry.id === listMatch[2]);
    if (!item) {
      return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
    }
    if (req.method === 'PATCH' && !listMatch[3]) {
      item.name = String(body.name ?? item.name);
      return json(res, 200, { item });
    }
    if (req.method === 'POST' && listMatch[3] === 'switch-off') {
      item.active = false;
      return json(res, 200, { item });
    }
    if (req.method === 'POST' && listMatch[3] === 'switch-on') {
      item.active = true;
      return json(res, 200, { item });
    }
  }

  json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
});

server.listen(8010, '127.0.0.1');
