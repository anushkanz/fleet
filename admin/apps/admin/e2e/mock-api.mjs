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
  'manager@example.test': {
    id: '01JMANAGER0000000000000000',
    name: 'Terry Manager',
    email: 'manager@example.test',
    roles: ['transport_manager'],
    twoStep: false,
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

function parseMultipart(raw, type) {
  const match = /boundary=(?:"([^"]+)"|([^;]+))/i.exec(type);
  const boundary = match?.[1] ?? match?.[2];
  const files = [];
  const fields = {};
  if (!boundary) return { multipart: true, files, fields };
  const parts = raw.toString('latin1').split(`--${boundary}`);
  for (const part of parts) {
    const split = part.indexOf('\r\n\r\n');
    if (split === -1) continue;
    const header = part.slice(0, split);
    let content = part.slice(split + 4);
    if (content.endsWith('\r\n')) content = content.slice(0, -2);
    const name = /name="([^"]+)"/.exec(header)?.[1];
    const filename = /filename="([^"]+)"/.exec(header)?.[1];
    if (!name) continue;
    if (filename) {
      files.push({ name, filename, content: Buffer.from(content, 'latin1') });
    } else {
      fields[name] = content;
    }
  }
  return { multipart: true, files, fields, ...fields };
}

function readBody(req) {
  return new Promise((resolve) => {
    const chunks = [];
    req.on('data', (chunk) => chunks.push(chunk));
    req.on('end', () => {
      const raw = Buffer.concat(chunks);
      const type = String(req.headers['content-type'] ?? '');
      if (type.includes('multipart/form-data')) {
        resolve(parseMultipart(raw, type));
        return;
      }
      const text = raw.toString('utf8');
      resolve(text ? JSON.parse(text) : {});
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

function canManageVehicles(token) {
  return token === 'manager-token';
}

function canEnterTrips(token) {
  return token === 'manager-token' || token === 'clerk-token';
}

function canEnterMoney(token) {
  return token === 'manager-token' || token === 'clerk-token';
}

function canViewInvoices(token) {
  return canEnterMoney(token) || token === 'senior-token';
}

function personFor(token) {
  if (token === 'manager-token') {
    return { id: '01JMANAGER0000000000000000', name: 'Terry Manager' };
  }
  if (token === 'clerk-token') {
    return { id: '01JCLERK000000000000000000', name: 'Casey Clerk' };
  }
  return null;
}

function withExpenseReview(expense, token) {
  const entered = personFor(token);
  return {
    ...expense,
    needs_review: !expense.cancelled && !expense.reviewed,
    needs_second_review: false,
    second_reviewed: false,
    entered_by: expense.entered_by ?? entered,
    reviewed_by: expense.reviewed_by ?? null,
    second_reviewed_by: null,
    same_person: Boolean(
      expense.entered_by && expense.reviewed_by && expense.entered_by.id === expense.reviewed_by.id,
    ),
  };
}

function canOpenFiles(token) {
  return canEnterTrips(token) || token === 'senior-token';
}

function canViewReports(token) {
  return token === 'manager-token' || token === 'senior-token';
}

const reportVehicle = {
  id: '01JVEHICLEREPORT000000000',
  registration_number: 'WP CAB-1234',
  group: { id: '01JGROUPCOL00000000000000', name: 'Colombo' },
};
const reportDriver = { id: '01JDRIVER00000000000000001', name: 'Nimal Perera' };
let reportExports = [];
const reportInvoiceId = '01JINVOICEREPORT000000000';
const reportTrip = {
  id: '01JTRIPREPORT000000000000',
  date: '2026-12-12',
  vehicle: reportVehicle.id,
  driver: reportDriver.id,
  kilometres: 40,
  cancelled: false,
};
const reportFill = {
  id: '01JFUELREPORT000000000000',
  date: '2026-12-12',
  vehicle: reportVehicle.id,
  litres: '40.50',
  fill_cost_cents: 125050,
  price_per_litre_cents: 3088,
  expense_id: '01JEXPENSEREPORTFUEL00000',
  expense_amount_cents: 125050,
  cancelled: false,
};
const reportExpenseWithInvoice = {
  id: '01JEXPENSEREPORTINV000000',
  date: '2026-12-11',
  vehicle: reportVehicle.id,
  category: 'Parking',
  amount_cents: 100000,
  invoice: reportInvoiceId,
  invoice_missing: false,
  reviewed: true,
  cancelled: false,
};
const reportExpenseMissing = {
  id: '01JEXPENSEREPORTMISS00000',
  date: '2026-12-10',
  vehicle: reportVehicle.id,
  category: 'Parking',
  amount_cents: 250000,
  invoice: null,
  invoice_missing: true,
  reviewed: true,
  cancelled: false,
};
const reportFuelExpense = {
  id: '01JEXPENSEREPORTFUEL00000',
  date: '2026-12-12',
  vehicle: reportVehicle.id,
  category: 'Fuel',
  amount_cents: 125050,
  invoice: null,
  invoice_missing: true,
  reviewed: true,
  cancelled: false,
};

function reportFigures(scale = 1) {
  return {
    trip_count: 1 * scale,
    kilometres: 40 * scale,
    fuel_litres_hundredths: 4050 * scale,
    fuel_litres: scale === 1 ? '40.50' : '0.00',
    fuel_fill_cost_cents: 125050 * scale,
    fuel_expense_cents: 125050 * scale,
    fuel_price_per_litre_cents: scale === 1 ? 3088 : null,
    expense_with_invoice_cents: 100000 * scale,
    expense_without_invoice_cents: 375050 * scale,
    expense_invoice_difference_cents: -275050 * scale,
    expense_total_cents: 475050 * scale,
  };
}

function emptyFigures() {
  return {
    trip_count: 0,
    kilometres: 0,
    fuel_litres_hundredths: 0,
    fuel_litres: '0.00',
    fuel_fill_cost_cents: 0,
    fuel_expense_cents: 0,
    fuel_price_per_litre_cents: null,
    expense_with_invoice_cents: 0,
    expense_without_invoice_cents: 0,
    expense_invoice_difference_cents: 0,
    expense_total_cents: 0,
  };
}

function reportPeriodFrom(url) {
  const from = url.searchParams.get('from');
  const to = url.searchParams.get('to');
  if (!from || !to) {
    return { error: true };
  }
  return {
    period: { from, to },
    previous_period: { from: '2026-12-03', to: '2026-12-09' },
    filters: {
      vehicle: url.searchParams.get('vehicle'),
      group: url.searchParams.get('group'),
      driver: url.searchParams.get('driver'),
    },
  };
}

function summaryReport(url, vehicle) {
  const meta = reportPeriodFrom(url);
  if (meta.error) return meta;
  return {
    ...meta,
    ...(vehicle ? { vehicle } : {}),
    current: reportFigures(),
    previous: emptyFigures(),
    entries: {
      trips: [reportTrip],
      fuel: [reportFill],
      expenses: [reportExpenseMissing, reportExpenseWithInvoice, reportFuelExpense],
    },
    missing_invoices: [reportExpenseMissing, reportFuelExpense],
    separate: {
      cancelled_trips: [],
      cancelled_fuel: [],
      cancelled_expenses: [],
      unreviewed_expenses: [],
    },
  };
}

function tokenFor(user) {
  if (user.roles.includes('transport_manager')) return 'manager-token';
  if (user.roles.includes('clerk')) return 'clerk-token';
  if (user.roles.includes('senior_manager')) return 'senior-token';
  return 'admin-token';
}

function findUser(id) {
  return users.find((user) => user.id === id);
}

function isAdministratorRole(role) {
  return role === 'administrator' || role === 'super_admin';
}

const lists = {
  'vehicle-types': [
    { id: '01JTYPEVAN000000000000000', list: 'vehicle-types', name: 'Van', active: true },
  ],
  'vehicle-groups': [
    { id: '01JGROUPCOL00000000000000', list: 'vehicle-groups', name: 'Colombo', active: true },
  ],
  'fuel-types': [
    { id: '01JFUELDIESEL000000000000', list: 'fuel-types', name: 'Diesel', active: true },
  ],
  'expense-categories': [
    { id: '01JCATFUEL000000000000000', list: 'expense-categories', name: 'Fuel', active: true },
  ],
  suppliers: [
    { id: '01JSUPCITY000000000000000', list: 'suppliers', name: 'City Fuel', active: true },
  ],
  garages: [
    { id: '01JGARAGEHARBOUR000000000', list: 'garages', name: 'Harbour Garage', active: true },
  ],
};

let vehicles = [];
let files = [];
let documents = [];
let imports = [];
let drivers = [
  {
    id: '01JDRIVER00000000000000001',
    name: 'Nimal Perera',
    contact_details: '077 000 0000',
    licence_number: 'B1234567',
    licence_classes: ['B'],
    licence_expiry: '2027-06-30',
    cancelled: false,
    cancellation_reason: null,
    not_working: false,
  },
];
let jobs = [];
let trips = [];
let fuelFills = [];
const tripKeys = new Map();
const droppedTripKeys = new Set();

function withFuelFigures(fill) {
  const litres = Number(fill.litres);
  const vehicle = vehicles.find((entry) => entry.id === fill.vehicle.id);
  const warnings = [];
  if (vehicle && litres > vehicle.tank_size) {
    warnings.push({ code: 'tank_size', message: 'Litres exceed the tank size.' });
  }
  const earlierFull = [...fuelFills]
    .filter(
      (entry) =>
        entry.vehicle.id === fill.vehicle.id &&
        !entry.cancelled &&
        entry.full_tank &&
        entry.id !== fill.id,
    )
    .at(-1);
  let kmPerLitre = null;
  if (fill.full_tank && earlierFull) {
    const after = fuelFills.filter(
      (entry) =>
        entry.vehicle.id === fill.vehicle.id &&
        !entry.cancelled &&
        fuelFills.indexOf(entry) > fuelFills.indexOf(earlierFull) &&
        fuelFills.indexOf(entry) <= fuelFills.indexOf(fill),
    );
    const totalLitres = after.reduce((sum, entry) => sum + Number(entry.litres), 0);
    if (totalLitres > 0) {
      kmPerLitre = ((fill.mileage - earlierFull.mileage) / totalLitres).toFixed(2);
    }
  }
  return { ...fill, km_per_litre: kmPerLitre, warnings };
}

function colomboToday() {
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Colombo',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(new Date());
}

function daysUntil(expiresOn) {
  const today = Date.parse(`${colomboToday()}T00:00:00+05:30`);
  const expiry = Date.parse(`${expiresOn}T00:00:00+05:30`);
  return Math.round((expiry - today) / 86400000);
}

function reminderDays(days) {
  return days === 30 || days === 14 || days === 7;
}

function expiryStatus(expiresOn) {
  if (expiresOn < '2026-12-24') return 'expired';
  if (expiresOn <= '2026-12-31') return 'expiring_7';
  if (expiresOn <= '2027-01-07') return 'expiring_14';
  if (expiresOn <= '2027-01-23') return 'expiring_30';
  return 'ok';
}

function listItem(list, id) {
  return lists[list].find((item) => item.id === id);
}

function addMonths(date, months) {
  const next = new Date(`${date}T00:00:00+05:30`);
  next.setUTCMonth(next.getUTCMonth() + months);
  return new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Colombo',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).format(next);
}

function planDue(plan, vehicle) {
  const dueOn = addMonths(plan.last_serviced_on, plan.interval_months);
  const dueMileage = plan.last_serviced_mileage + plan.interval_km;
  const today = '2026-12-24';
  const due = today >= dueOn || vehicle.current_mileage >= dueMileage;
  if (due) {
    const graceDate = new Date(`${dueOn}T00:00:00+05:30`);
    graceDate.setUTCDate(graceDate.getUTCDate() + 7);
    const graceEnds = new Intl.DateTimeFormat('en-CA', {
      timeZone: 'Asia/Colombo',
      year: 'numeric',
      month: '2-digit',
      day: '2-digit',
    }).format(graceDate);
    const overdue = today > graceEnds || vehicle.current_mileage > dueMileage + 1000;
    return {
      due_on: dueOn,
      due_mileage: dueMileage,
      status: overdue ? 'overdue' : 'due',
      blocked: overdue,
    };
  }
  const days = daysUntil(dueOn);
  const kmUntil = dueMileage - vehicle.current_mileage;
  const warning = days <= 7 || kmUntil <= 1000;
  return {
    due_on: dueOn,
    due_mileage: dueMileage,
    status: warning ? 'warning' : 'ok',
    blocked: false,
  };
}

function refreshVehicleService(vehicle) {
  const plans = servicePlans.filter((plan) => plan.vehicle.id === vehicle.id && !plan.cancelled);
  let status = 'ok';
  let blocked = false;
  const rank = { ok: 0, warning: 1, due: 2, overdue: 3 };
  for (const plan of plans) {
    const due = planDue(plan, vehicle);
    plan.due_on = due.due_on;
    plan.due_mileage = due.due_mileage;
    plan.status = due.status;
    plan.blocked = due.blocked;
    if (rank[due.status] > rank[status]) status = due.status;
    blocked = blocked || due.blocked;
  }
  vehicle.service_status = status;
  vehicle.service_blocked = blocked;
}

function applyTypePlans(vehicle) {
  for (const typePlan of serviceTypePlans.filter(
    (plan) => !plan.cancelled && plan.vehicle_type.id === vehicle.vehicle_type.id,
  )) {
    if (
      servicePlans.some(
        (plan) => plan.vehicle.id === vehicle.id && plan.name === typePlan.name && !plan.cancelled,
      )
    ) {
      continue;
    }
    const created = {
      id: `01JSPL${String(servicePlans.length).padStart(20, '0')}`,
      vehicle: {
        id: vehicle.id,
        registration_number: vehicle.registration_number,
        current_mileage: vehicle.current_mileage,
      },
      type_plan: { id: typePlan.id, name: typePlan.name },
      name: typePlan.name,
      interval_km: typePlan.interval_km,
      interval_months: typePlan.interval_months,
      started_on: '2026-12-24',
      started_mileage: vehicle.current_mileage,
      last_serviced_on: '2026-12-24',
      last_serviced_mileage: vehicle.current_mileage,
      due_on: '2026-12-24',
      due_mileage: vehicle.current_mileage,
      status: 'ok',
      blocked: false,
      cancelled: false,
      cancellation_reason: null,
    };
    servicePlans = [...servicePlans, created];
    refreshVehicleService(vehicle);
  }
}

function partLife(part, vehicle) {
  const endOn = addMonths(part.fitted_on, part.life_months);
  const endMileage = part.fitted_mileage + part.life_km;
  const today = '2026-12-24';
  const due = today >= endOn || vehicle.current_mileage >= endMileage;
  if (due) return { end_on: endOn, end_mileage: endMileage, status: 'due' };
  const days = daysUntil(endOn);
  const kmUntil = endMileage - vehicle.current_mileage;
  const warning = days <= 7 || kmUntil <= 1000;
  return { end_on: endOn, end_mileage: endMileage, status: warning ? 'warning' : 'ok' };
}

function refreshPart(part) {
  const vehicle = vehicles.find((entry) => entry.id === part.vehicle.id);
  const life = partLife(part, vehicle ?? { current_mileage: part.fitted_mileage });
  part.end_on = life.end_on;
  part.end_mileage = life.end_mileage;
  part.status = part.cancelled || part.replaced ? 'ok' : life.status;
}

function vehiclePayload(body, current) {
  const type = listItem('vehicle-types', body.vehicle_type) ?? current?.vehicle_type;
  const group = listItem('vehicle-groups', body.vehicle_group) ?? current?.vehicle_group;
  const fuel = listItem('fuel-types', body.fuel_type) ?? current?.fuel_type;
  return {
    id: current?.id ?? `01JVEH${String(vehicles.length).padStart(20, '0')}`,
    registration_number: String(body.registration_number ?? current?.registration_number ?? ''),
    vehicle_type: { id: type.id, name: type.name },
    vehicle_group: { id: group.id, name: group.name },
    fuel_type: { id: fuel.id, name: fuel.name },
    ownership: String(body.ownership ?? current?.ownership ?? ''),
    status: String(body.status ?? current?.status ?? 'available'),
    tank_size: Number(body.tank_size ?? current?.tank_size ?? 0),
    current_mileage: Number(body.current_mileage ?? current?.current_mileage ?? 0),
    cancelled: current?.cancelled ?? false,
    cancellation_reason: current?.cancellation_reason ?? null,
    service_status: current?.service_status ?? 'ok',
    service_blocked: current?.service_blocked ?? false,
  };
}

let settings = {
  reminder_days: [],
  daily_email_time: null,
  second_review: false,
};

let pendingTwoStepEmail = 'admin@example.test';
const languages = {
  'clerk@example.test': 'en',
  'admin@example.test': 'en',
  'senior@example.test': 'en',
  'manager@example.test': 'en',
};
let translationOverrides = [];
const emailReview = {
  'email.password.action': {
    en: 'Set password',
    si: 'මුරපදය සකසන්න',
    ta: 'கடவுச்சொல்லை அமை',
  },
};

function accountForToken(token) {
  return Object.values(accounts).find((user) => tokenFor(user) === token);
}
let invoices = [];
let expenses = [];
let repairs = [];
let incidents = [];
let serviceTypePlans = [];
let servicePlans = [];
let serviceRecords = [];
let vehicleParts = [];
let months = [];
let monthChanges = [];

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
      pendingTwoStepEmail = user.email;
      return json(res, 200, {
        status: 'two_factor_setup_required',
        setup_token: 'setup-token',
        secret: 'JBSWY3DPEHPK3PXP',
        otpauth_url: `otpauth://totp/Fleet:${user.email}?secret=JBSWY3DPEHPK3PXP`,
      });
    }
    return json(res, 200, {
      status: 'authenticated',
      token: tokenFor(user),
      token_type: 'Bearer',
      user: {
        id: user.email === 'manager@example.test' ? 3 : 1,
        name: user.name,
        email: user.email,
        language: languages[user.email] ?? 'en',
        roles: user.roles,
      },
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
    const user = accounts[pendingTwoStepEmail] ?? accounts['admin@example.test'];
    return json(res, 200, {
      status: 'authenticated',
      token: tokenFor(user),
      token_type: 'Bearer',
      user: {
        id: 2,
        name: user.name,
        email: user.email,
        language: languages[user.email] ?? 'en',
        roles: user.roles,
      },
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

  if (path === '/language' || path === '/translations' || path === '/translations/review') {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
  }

  if (req.method === 'PUT' && path === '/language') {
    const user = accountForToken(token);
    const language = String(body.language ?? '');
    if (!user || !['en', 'si', 'ta'].includes(language)) {
      return json(res, 422, {
        message: 'The given data was invalid.',
        code: 'validation_failed',
        errors: { language: ['The selected language is invalid.'] },
      });
    }
    languages[user.email] = language;
    return json(res, 200, {
      user: {
        id: 1,
        name: user.name,
        email: user.email,
        language,
        roles: user.roles,
      },
    });
  }

  if (req.method === 'GET' && path === '/translations') {
    const user = accountForToken(token);
    return json(res, 200, {
      language: user ? (languages[user.email] ?? 'en') : 'en',
      strings: {},
      overrides: translationOverrides,
    });
  }

  if (req.method === 'GET' && path === '/translations/review') {
    return json(res, 200, { strings: emailReview });
  }

  if (req.method === 'PUT' && path === '/translations') {
    const locale = String(body.locale ?? '');
    const key = String(body.key ?? '');
    const value = String(body.value ?? '');
    if (!['si', 'ta'].includes(locale) || key === '' || value === '') {
      return json(res, 422, {
        message: 'The given data was invalid.',
        code: 'validation_failed',
        errors: { locale: ['The selected locale is invalid.'] },
      });
    }
    translationOverrides = translationOverrides.filter(
      (row) => !(row.locale === locale && row.key === key),
    );
    const override = { id: '01JTRANS000000000000000000', locale, key, value };
    translationOverrides.push(override);
    return json(res, 200, { override });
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
    const readingVehicleList =
      req.method === 'GET' &&
      /^\/lists\/(vehicle-types|vehicle-groups|fuel-types)$/.test(path) &&
      canManageVehicles(token);
    const readingVehicleTypes =
      req.method === 'GET' && path === '/lists/vehicle-types' && canEnterTrips(token);
    const readingMoneyList =
      req.method === 'GET' &&
      /^\/lists\/(expense-categories|suppliers)$/.test(path) &&
      canEnterMoney(token);
    const readingGarages =
      req.method === 'GET' && path === '/lists/garages' && canEnterTrips(token);
    if (
      !canManageUsers(token) &&
      !readingVehicleList &&
      !readingVehicleTypes &&
      !readingMoneyList &&
      !readingGarages
    ) {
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

  if (path === '/files' || path.startsWith('/files/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    const writing = req.method === 'POST' && path === '/files';
    if (writing ? !canEnterMoney(token) && !canManageVehicles(token) : !canOpenFiles(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'POST' && path === '/files') {
      const uploaded = Array.isArray(body.files) ? body.files[0] : null;
      const file = {
        id: `01JFILE${String(files.length).padStart(19, '0')}`,
        original_name: uploaded?.filename ?? 'document.pdf',
        mime: 'application/pdf',
        size: uploaded?.content?.length ?? 12,
      };
      files = [...files, file];
      return json(res, 201, { file });
    }
    const fileMatch = path.match(/^\/files\/([^/]+)(?:\/(link))?$/);
    if (fileMatch) {
      const file = files.find((entry) => entry.id === fileMatch[1]);
      if (!file) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      if (req.method === 'GET' && !fileMatch[2]) {
        return json(res, 200, { file });
      }
      if (req.method === 'POST' && fileMatch[2] === 'link') {
        return json(res, 200, {
          link: { url: 'https://example.test/file', expires_at: '2026-12-24T12:00:00Z' },
        });
      }
    }
  }

  const documentsMatch = path.match(/^\/vehicles\/([^/]+)\/documents(?:\/([^/]+)\/renew)?$/);
  if (documentsMatch) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canManageVehicles(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    const vehicle = vehicles.find((entry) => entry.id === documentsMatch[1]);
    if (!vehicle) {
      return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
    }
    if (req.method === 'GET' && !documentsMatch[2]) {
      return json(res, 200, {
        documents: documents.filter((entry) => entry.vehicle_id === vehicle.id),
      });
    }
    if (req.method === 'POST' && !documentsMatch[2]) {
      const file = files.find((entry) => entry.id === body.file);
      const created = {
        id: `01JDOC${String(documents.length).padStart(20, '0')}`,
        vehicle_id: vehicle.id,
        type: String(body.type ?? ''),
        number: String(body.number ?? ''),
        starts_on: String(body.starts_on ?? ''),
        expires_on: String(body.expires_on ?? ''),
        file: { id: file?.id ?? '', original_name: file?.original_name ?? 'document.pdf' },
        current: true,
        expiry_status: expiryStatus(String(body.expires_on ?? '')),
      };
      documents = [...documents, created];
      return json(res, 201, { document: created });
    }
    if (req.method === 'POST' && documentsMatch[2]) {
      const current = documents.find((entry) => entry.id === documentsMatch[2]);
      if (!current) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      current.current = false;
      const file = files.find((entry) => entry.id === body.file);
      const renewed = {
        id: `01JDOC${String(documents.length).padStart(20, '0')}`,
        vehicle_id: vehicle.id,
        type: current.type,
        number: String(body.number ?? ''),
        starts_on: String(body.starts_on ?? ''),
        expires_on: String(body.expires_on ?? ''),
        file: { id: file?.id ?? '', original_name: file?.original_name ?? 'document.pdf' },
        current: true,
        expiry_status: expiryStatus(String(body.expires_on ?? '')),
      };
      documents = [...documents, renewed];
      return json(res, 200, { document: renewed });
    }
  }

  if (path === '/vehicles' || path.startsWith('/vehicles/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    const reading = req.method === 'GET' && !path.includes('/documents');
    if (reading ? !canEnterTrips(token) : !canManageVehicles(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
  }

  if (req.method === 'GET' && path === '/vehicles') {
    return json(res, 200, { vehicles });
  }

  if (req.method === 'POST' && path === '/vehicles') {
    const created = vehiclePayload(body);
    vehicles = [...vehicles, created];
    applyTypePlans(created);
    return json(res, 201, { vehicle: created });
  }

  const vehicleMatch = path.match(/^\/vehicles\/([^/]+)(?:\/(cancel))?$/);
  if (vehicleMatch) {
    const vehicle = vehicles.find((entry) => entry.id === vehicleMatch[1]);
    if (!vehicle) {
      return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
    }
    if (req.method === 'GET' && !vehicleMatch[2]) {
      return json(res, 200, { vehicle });
    }
    if (req.method === 'PATCH' && !vehicleMatch[2]) {
      if (vehicle.cancelled) {
        return json(res, 409, {
          message: 'This vehicle is cancelled.',
          code: 'conflict',
          errors: {},
        });
      }
      Object.assign(vehicle, vehiclePayload(body, vehicle));
      return json(res, 200, { vehicle });
    }
    if (req.method === 'POST' && vehicleMatch[2] === 'cancel') {
      vehicle.cancelled = true;
      vehicle.cancellation_reason = String(body.reason ?? '');
      return json(res, 200, { vehicle });
    }
  }

  if (
    path === '/drivers' ||
    path.startsWith('/drivers/') ||
    path === '/jobs' ||
    path.startsWith('/jobs/')
  ) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    const reading = req.method === 'GET';
    if (reading ? !canEnterTrips(token) : !canManageVehicles(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
  }

  if (req.method === 'GET' && path === '/drivers') {
    return json(res, 200, { drivers });
  }

  const leaveMatch = path.match(/^\/drivers\/([^/]+)\/(not-working|working)$/);
  if (req.method === 'POST' && leaveMatch) {
    const driver = drivers.find((entry) => entry.id === leaveMatch[1]);
    if (!driver) {
      return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
    }
    driver.not_working = leaveMatch[2] === 'not-working';
    return json(res, 200, { driver });
  }

  if (req.method === 'GET' && path === '/jobs') {
    return json(res, 200, { jobs });
  }

  if (req.method === 'POST' && path === '/jobs') {
    const vehicle = vehicles.find((entry) => entry.id === body.vehicle);
    const driver = drivers.find((entry) => entry.id === body.driver);
    if (!vehicle || !driver) {
      return json(res, 422, {
        message: 'The given data was invalid.',
        code: 'validation_failed',
        errors: { vehicle: ['Choose a vehicle that exists.'] },
      });
    }
    if (vehicle.status === 'under_repair') {
      return json(res, 409, {
        message: 'This vehicle is under repair.',
        code: 'conflict',
        errors: {},
      });
    }
    if (driver.not_working) {
      return json(res, 409, {
        message: 'This driver is on leave or not working.',
        code: 'conflict',
        errors: {},
      });
    }
    const created = {
      id: `01JJOB${String(jobs.length).padStart(20, '0')}`,
      purpose: String(body.purpose ?? ''),
      destination: String(body.destination ?? ''),
      planned_start: String(body.planned_start ?? ''),
      planned_end: String(body.planned_end ?? ''),
      vehicle: { id: vehicle.id, registration_number: vehicle.registration_number },
      driver: { id: driver.id, name: driver.name },
      warnings_confirmed: Boolean(body.confirm_warnings),
      cancelled: false,
      cancellation_reason: null,
    };
    jobs = [...jobs, created];
    return json(res, 201, { job: created });
  }

  const jobMatch = path.match(/^\/jobs\/([^/]+)(?:\/(cancel))?$/);
  if (jobMatch) {
    const job = jobs.find((entry) => entry.id === jobMatch[1]);
    if (!job) {
      return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
    }
    if (req.method === 'GET' && !jobMatch[2]) {
      return json(res, 200, { job });
    }
    if (req.method === 'PATCH' && !jobMatch[2]) {
      if (job.cancelled) {
        return json(res, 409, { message: 'This job is cancelled.', code: 'conflict', errors: {} });
      }
      const vehicle = vehicles.find((entry) => entry.id === body.vehicle) ?? {
        id: job.vehicle.id,
        registration_number: job.vehicle.registration_number,
      };
      const driver = drivers.find((entry) => entry.id === body.driver) ?? {
        id: job.driver.id,
        name: job.driver.name,
      };
      Object.assign(job, {
        purpose: String(body.purpose ?? job.purpose),
        destination: String(body.destination ?? job.destination),
        planned_start: String(body.planned_start ?? job.planned_start),
        planned_end: String(body.planned_end ?? job.planned_end),
        vehicle: { id: vehicle.id, registration_number: vehicle.registration_number },
        driver: { id: driver.id, name: driver.name },
      });
      return json(res, 200, { job });
    }
    if (req.method === 'POST' && jobMatch[2] === 'cancel') {
      job.cancelled = true;
      job.cancellation_reason = String(body.reason ?? '');
      return json(res, 200, { job });
    }
  }

  if (path === '/trips' || path.startsWith('/trips/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canEnterTrips(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && path === '/trips') {
      return json(res, 200, { trips });
    }
    if (req.method === 'GET' && path === '/trips/print') {
      const pdf = '%PDF-1.4 paper book';
      res.writeHead(200, {
        'Content-Type': 'application/pdf',
        'Content-Disposition': 'attachment; filename="paper-book.pdf"',
        'X-Request-Id': '01JABCDEFGHJKMNPQRSTVWXYZ0',
      });
      res.end(pdf);
      return;
    }
    if (req.method === 'POST' && path === '/trips') {
      const key = String(req.headers['idempotency-key'] ?? '');
      if (key && tripKeys.has(key)) {
        return json(res, 200, { trip: tripKeys.get(key) });
      }
      const vehicle = vehicles.find((entry) => entry.id === body.vehicle);
      const driver = drivers.find((entry) => entry.id === body.driver);
      if (!vehicle || !driver) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { vehicle: ['Choose a vehicle that exists.'] },
        });
      }
      const file = files.find((entry) => entry.id === body.photo);
      const created = {
        id: `01JTRIP${String(trips.length).padStart(19, '0')}`,
        date: String(body.date ?? ''),
        vehicle: { id: vehicle.id, registration_number: vehicle.registration_number },
        driver: { id: driver.id, name: driver.name },
        start_mileage: Number(body.start_mileage ?? 0),
        end_mileage: Number(body.end_mileage ?? 0),
        details: String(body.details ?? ''),
        use: String(body.use ?? 'official'),
        job: body.job
          ? {
              id: String(body.job),
              purpose: jobs.find((entry) => entry.id === body.job)?.purpose ?? 'Job',
            }
          : null,
        mismatch_reason: body.mismatch_reason || null,
        photo: file ? { id: file.id, original_name: file.original_name } : null,
        reviewed: false,
        needs_review: true,
        cancelled: false,
        cancellation_reason: null,
      };
      trips = [...trips, created];
      vehicle.current_mileage = created.end_mileage;
      if (key) tripKeys.set(key, created);
      if (created.details === 'Connection drop' && key && !droppedTripKeys.has(key)) {
        droppedTripKeys.add(key);
        return json(res, 503, {
          message: 'The system is not answering. Please try again.',
          code: 'unreachable',
          errors: {},
        });
      }
      return json(res, 201, { trip: created });
    }
    const tripMatch = path.match(/^\/trips\/([^/]+)(?:\/(cancel|review))?$/);
    if (tripMatch) {
      const trip = trips.find((entry) => entry.id === tripMatch[1]);
      if (!trip) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      if (req.method === 'GET' && !tripMatch[2]) {
        return json(res, 200, { trip });
      }
      if (req.method === 'PATCH' && !tripMatch[2]) {
        if (trip.cancelled) {
          return json(res, 409, {
            message: 'This trip is cancelled.',
            code: 'conflict',
            errors: {},
          });
        }
        if (trip.reviewed && token === 'clerk-token') {
          return json(res, 409, {
            message: 'This trip is reviewed.',
            code: 'conflict',
            errors: {},
          });
        }
        Object.assign(trip, {
          date: String(body.date ?? trip.date),
          start_mileage: Number(body.start_mileage ?? trip.start_mileage),
          end_mileage: Number(body.end_mileage ?? trip.end_mileage),
          details: String(body.details ?? trip.details),
          use: String(body.use ?? trip.use),
        });
        return json(res, 200, { trip });
      }
      if (req.method === 'POST' && tripMatch[2] === 'cancel') {
        trip.cancelled = true;
        trip.needs_review = false;
        trip.cancellation_reason = String(body.reason ?? '');
        return json(res, 200, { trip });
      }
      if (req.method === 'POST' && tripMatch[2] === 'review') {
        if (!canManageVehicles(token)) {
          return json(res, 403, {
            message: 'This action is unauthorized.',
            code: 'forbidden',
            errors: {},
          });
        }
        trip.reviewed = true;
        trip.needs_review = false;
        return json(res, 200, { trip });
      }
    }
  }

  if (path === '/imports' || path.startsWith('/imports/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canManageVehicles(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && path === '/imports') {
      return json(res, 200, { imports });
    }
    const templateMatch = path.match(/^\/imports\/templates\/(vehicles|drivers|documents)$/);
    if (req.method === 'GET' && templateMatch) {
      const headers = {
        vehicles:
          'registration_number,vehicle_type,vehicle_group,fuel_type,ownership,status,tank_size,current_mileage\n',
        drivers: 'name,contact_details,licence_number,licence_classes,licence_expiry\n',
        documents: 'registration_number,type,number,starts_on,expires_on,file_name\n',
      };
      const format = url.searchParams.get('format') === 'xlsx' ? 'xlsx' : 'csv';
      res.writeHead(200, {
        'Content-Type':
          format === 'xlsx'
            ? 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'
            : 'text/csv; charset=UTF-8',
        'Content-Disposition': `attachment; filename="${templateMatch[1]}.${format}"`,
        'X-Request-Id': '01JABCDEFGHJKMNPQRSTVWXYZ0',
      });
      res.end(headers[templateMatch[1]]);
      return;
    }
    const previewMatch = path.match(/^\/imports\/(vehicles|drivers|documents)\/preview$/);
    const saveMatch = path.match(/^\/imports\/(vehicles|drivers|documents)$/);
    if (req.method === 'POST' && (previewMatch || saveMatch)) {
      const kind = (previewMatch ?? saveMatch)[1];
      const uploaded = Array.isArray(body.files) ? body.files[0] : null;
      const text = uploaded ? uploaded.content.toString('utf8') : '';
      const lines = text.split(/\r?\n/).filter((line) => line.trim() !== '');
      const problems = [];
      if (lines.length < 2) {
        problems.push({ row: 2, messages: ['The spreadsheet has no rows to import.'] });
      } else if (kind === 'vehicles') {
        const registration = lines[1].split(',')[0];
        if (vehicles.some((vehicle) => vehicle.registration_number === registration)) {
          problems.push({ row: 2, messages: ['This registration number is already used.'] });
        }
      }
      if (previewMatch) {
        return json(res, 200, {
          kind,
          can_save: problems.length === 0,
          problems,
          rows: problems.length === 0 ? [{ row: 2 }] : [],
        });
      }
      if (problems.length > 0) {
        return json(res, 422, {
          message: 'Fix every problem before saving. Nothing was imported.',
          code: 'validation_failed',
          errors: { file: ['Fix every problem before saving. Nothing was imported.'] },
        });
      }
      if (kind === 'vehicles') {
        const cells = lines[1].split(',');
        vehicles = [
          ...vehicles,
          vehiclePayload({
            registration_number: cells[0],
            vehicle_type: lists['vehicle-types'][0].id,
            vehicle_group: lists['vehicle-groups'][0].id,
            fuel_type: lists['fuel-types'][0].id,
            ownership: cells[4],
            status: cells[5] || 'available',
            tank_size: cells[6],
            current_mileage: cells[7],
          }),
        ];
      }
      if (kind === 'drivers') {
        const cells = lines[1].split(',');
        drivers = [
          ...drivers,
          {
            id: `01JDRIVER${String(drivers.length).padStart(17, '0')}`,
            name: cells[0],
            contact_details: cells[1],
            licence_number: cells[2],
            licence_classes: String(cells[3] ?? 'B')
              .replaceAll('"', '')
              .split(',')
              .map((item) => item.trim()),
            licence_expiry: cells[4],
            cancelled: false,
            cancellation_reason: null,
            not_working: false,
          },
        ];
      }
      const created = {
        id: `01JIMPORT${String(imports.length).padStart(17, '0')}`,
        kind,
        rows: 1,
        undone: false,
        undo_reason: null,
        can_undo: true,
      };
      imports = [created, ...imports];
      return json(res, 201, { import: created });
    }
    const undoMatch = path.match(/^\/imports\/([^/]+)\/undo$/);
    if (req.method === 'POST' && undoMatch) {
      const item = imports.find((entry) => entry.id === undoMatch[1]);
      if (!item) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      item.undone = true;
      item.can_undo = false;
      item.undo_reason = String(body.reason ?? '');
      return json(res, 200, { import: item });
    }
  }

  if (path === '/fuel' || path.startsWith('/fuel/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canEnterTrips(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && path === '/fuel') {
      return json(res, 200, { fuel: fuelFills.map(withFuelFigures) });
    }
    if (req.method === 'POST' && path === '/fuel') {
      const vehicle = vehicles.find((entry) => entry.id === body.vehicle);
      if (!vehicle) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { vehicle: ['Choose a vehicle that exists.'] },
        });
      }
      const created = {
        id: `01JFUEL${String(fuelFills.length).padStart(19, '0')}`,
        date: String(body.date ?? ''),
        vehicle: { id: vehicle.id, registration_number: vehicle.registration_number },
        mileage: Number(body.mileage ?? 0),
        litres: String(body.litres ?? ''),
        cost: Number(body.cost ?? 0),
        full_tank: Boolean(body.full_tank),
        method: String(body.method ?? 'cash'),
        card_last_four: body.method === 'card' ? String(body.card_last_four ?? '') : null,
        coupon_code: body.method === 'coupon' ? String(body.coupon_code ?? '') : null,
        cancelled: false,
        cancellation_reason: null,
      };
      fuelFills = [...fuelFills, created];
      return json(res, 201, { fuel: withFuelFigures(created) });
    }
  }

  if (
    path === '/invoices' ||
    path.startsWith('/invoices/') ||
    path === '/expenses' ||
    path.startsWith('/expenses/')
  ) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    const invoiceRead =
      req.method === 'GET' && (path === '/invoices' || path.startsWith('/invoices/'));
    if (invoiceRead ? !canViewInvoices(token) : !canEnterMoney(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && path === '/invoices') {
      const samePerson = url.searchParams.get('same_person') === '1';
      return json(res, 200, {
        invoices: samePerson ? invoices.filter((invoice) => invoice.same_person) : invoices,
      });
    }
    if (req.method === 'GET' && path === '/expenses') {
      const samePerson = url.searchParams.get('same_person') === '1';
      return json(res, 200, {
        expenses: samePerson ? expenses.filter((expense) => expense.same_person) : expenses,
      });
    }
    const invoiceMatch = path.match(/^\/invoices\/([^/]+)$/);
    if (req.method === 'GET' && invoiceMatch) {
      const invoice = invoices.find((entry) => entry.id === invoiceMatch[1]);
      if (!invoice && invoiceMatch[1] === reportInvoiceId) {
        return json(res, 200, {
          invoice: {
            id: reportInvoiceId,
            supplier: { id: '01JSUPCITY000000000000000', name: 'City Fuel' },
            number: 'INV-100',
            date: '2026-12-11',
            total: 100000,
            file: { id: '01JFILEREPORT000000000000', original_name: 'invoice.pdf' },
            lines: [],
            warnings: [],
            cancelled: false,
            cancellation_reason: null,
            reviewed: true,
          },
        });
      }
      if (!invoice) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      return json(res, 200, { invoice });
    }
    const expenseMatch = path.match(/^\/expenses\/([^/]+)$/);
    if (req.method === 'GET' && expenseMatch) {
      const expense = expenses.find((entry) => entry.id === expenseMatch[1]);
      if (!expense) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      return json(res, 200, { expense });
    }
    const reviewMatch = path.match(/^\/expenses\/([^/]+)\/review$/);
    if (req.method === 'POST' && reviewMatch) {
      if (token !== 'manager-token') {
        return json(res, 403, {
          message: 'This action is unauthorized.',
          code: 'forbidden',
          errors: {},
        });
      }
      const expense = expenses.find((entry) => entry.id === reviewMatch[1]);
      if (!expense) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      expense.reviewed = true;
      expense.needs_review = false;
      expense.reviewed_by = personFor(token);
      expense.same_person = Boolean(
        expense.entered_by &&
        expense.reviewed_by &&
        expense.entered_by.id === expense.reviewed_by.id,
      );
      for (const invoice of invoices) {
        invoice.lines = invoice.lines.map((line) =>
          line.id === expense.id ? { ...line, reviewed: true, needs_review: false } : line,
        );
        invoice.same_person = invoice.lines.some((line) => {
          const match = expenses.find((entry) => entry.id === line.id);
          return Boolean(match?.same_person);
        });
        invoice.reviewed = invoice.lines.every((line) => line.reviewed);
      }
      return json(res, 200, { expense });
    }
    if (req.method === 'POST' && path === '/expenses') {
      const vehicle = vehicles.find((entry) => entry.id === body.vehicle);
      const category = listItem('expense-categories', body.category);
      const supplier = listItem('suppliers', body.supplier);
      if (!vehicle || !category || !supplier) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { vehicle: ['Choose a vehicle.'] },
        });
      }
      const created = withExpenseReview(
        {
          id: `01JEXP${String(expenses.length).padStart(20, '0')}`,
          date: String(body.date ?? ''),
          vehicle: { id: vehicle.id, registration_number: vehicle.registration_number },
          category: { id: category.id, name: category.name },
          supplier: { id: supplier.id, name: supplier.name },
          description: String(body.description ?? ''),
          amount: Number(body.amount ?? 0),
          invoice: null,
          invoice_missing: true,
          cancelled: false,
          cancellation_reason: null,
          reviewed: false,
        },
        token,
      );
      expenses = [...expenses, created];
      const closed = months.find(
        (entry) =>
          entry.closed &&
          String(created.date).startsWith(`${entry.year}-${String(entry.month).padStart(2, '0')}`),
      );
      if (closed) {
        monthChanges = [
          {
            id: `01JMCH${String(monthChanges.length).padStart(20, '0')}`,
            year: closed.year,
            month: closed.month,
            record_type: 'expense',
            record_id: created.id,
            action: 'created',
            reason: String(body.reason ?? ''),
            who: personFor(token),
            when: '2026-12-24T04:30:00+00:00',
          },
          ...monthChanges,
        ];
      }
      return json(res, 201, { expense: created });
    }
    if (req.method === 'POST' && path === '/invoices') {
      const supplier = listItem('suppliers', body.supplier);
      const file = files.find((entry) => entry.id === body.file);
      if (!supplier || !file) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { supplier: ['Choose a supplier.'] },
        });
      }
      const invoiceId = `01JINV${String(invoices.length).padStart(20, '0')}`;
      const lines = [];
      if (Array.isArray(body.expenses) && body.expenses.length > 0) {
        for (const expenseId of body.expenses) {
          const expense = expenses.find((entry) => entry.id === expenseId);
          if (!expense) {
            return json(res, 422, {
              message: 'The given data was invalid.',
              code: 'validation_failed',
              errors: { expenses: ['Choose an expense that exists.'] },
            });
          }
          expense.invoice = {
            id: invoiceId,
            number: String(body.number ?? ''),
            file: { id: file.id, original_name: file.original_name },
          };
          expense.invoice_missing = false;
          lines.push({
            id: expense.id,
            vehicle: expense.vehicle,
            category: expense.category,
            description: expense.description,
            amount: expense.amount,
            reviewed: Boolean(expense.reviewed),
            needs_review: !expense.reviewed,
            needs_second_review: false,
            same_person: Boolean(expense.same_person),
          });
        }
      } else {
        for (const line of body.lines ?? []) {
          const vehicle = vehicles.find((entry) => entry.id === line.vehicle);
          const category = listItem('expense-categories', line.category);
          if (!vehicle || !category) {
            return json(res, 422, {
              message: 'The given data was invalid.',
              code: 'validation_failed',
              errors: { vehicle: ['Choose a vehicle.'] },
            });
          }
          const expense = withExpenseReview(
            {
              id: `01JEXP${String(expenses.length).padStart(20, '0')}`,
              date: String(body.date ?? ''),
              vehicle: { id: vehicle.id, registration_number: vehicle.registration_number },
              category: { id: category.id, name: category.name },
              supplier: { id: supplier.id, name: supplier.name },
              description: String(line.description ?? ''),
              amount: Number(line.amount ?? 0),
              invoice: {
                id: invoiceId,
                number: String(body.number ?? ''),
                file: { id: file.id, original_name: file.original_name },
              },
              invoice_missing: false,
              cancelled: false,
              cancellation_reason: null,
              reviewed: false,
            },
            token,
          );
          expenses = [...expenses, expense];
          lines.push({
            id: expense.id,
            vehicle: expense.vehicle,
            category: expense.category,
            description: expense.description,
            amount: expense.amount,
            reviewed: false,
            needs_review: true,
            needs_second_review: false,
            same_person: false,
          });
        }
      }
      const created = {
        id: invoiceId,
        supplier: { id: supplier.id, name: supplier.name },
        number: String(body.number ?? ''),
        date: String(body.date ?? ''),
        total: Number(body.total ?? 0),
        file: { id: file.id, original_name: file.original_name },
        lines,
        warnings: [],
        cancelled: false,
        cancellation_reason: null,
        reviewed: false,
        same_person: false,
        repair: body.repair ? { id: String(body.repair) } : null,
      };
      invoices = [...invoices, created];
      if (body.repair) {
        const repair = repairs.find((entry) => entry.id === body.repair);
        if (repair) {
          repair.invoices = [
            ...repair.invoices,
            { id: created.id, number: created.number, cancelled: false },
          ];
        }
      }
      return json(res, 201, { invoice: created, warnings: [] });
    }
  }

  if (path === '/months' || path.startsWith('/months/') || path === '/month-changes') {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    const canReadMonths = token === 'manager-token' || token === 'senior-token';
    const canCloseMonths = token === 'manager-token';
    if (req.method === 'GET' && path === '/months') {
      if (!canReadMonths) {
        return json(res, 403, {
          message: 'This action is unauthorized.',
          code: 'forbidden',
          errors: {},
        });
      }
      return json(res, 200, { months });
    }
    if (req.method === 'GET' && path === '/month-changes') {
      if (!canReadMonths) {
        return json(res, 403, {
          message: 'This action is unauthorized.',
          code: 'forbidden',
          errors: {},
        });
      }
      return json(res, 200, { changes: monthChanges });
    }
    if (req.method === 'POST' && path === '/months/close') {
      if (!canCloseMonths) {
        return json(res, 403, {
          message: 'This action is unauthorized.',
          code: 'forbidden',
          errors: {},
        });
      }
      const year = Number(body.year);
      const month = Number(body.month);
      const existing = months.find((entry) => entry.year === year && entry.month === month);
      const closed = {
        id: existing?.id ?? `01JMON${String(months.length).padStart(20, '0')}`,
        year,
        month,
        closed: true,
        closed_at: '2026-12-24T04:30:00+00:00',
        closed_by: personFor(token),
        reopened_at: null,
        reopened_by: null,
      };
      months = existing
        ? months.map((entry) => (entry.id === existing.id ? closed : entry))
        : [closed, ...months];
      return json(res, 200, { month: closed });
    }
    const reopenMatch = path.match(/^\/months\/([^/]+)\/reopen$/);
    if (req.method === 'POST' && reopenMatch) {
      if (!canCloseMonths) {
        return json(res, 403, {
          message: 'This action is unauthorized.',
          code: 'forbidden',
          errors: {},
        });
      }
      const current = months.find((entry) => entry.id === reopenMatch[1]);
      if (!current) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      current.closed = false;
      current.reopened_at = '2026-12-24T04:30:00+00:00';
      current.reopened_by = personFor(token);
      return json(res, 200, { month: current });
    }
  }

  if (req.method === 'GET' && path === '/reminders') {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canEnterTrips(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    const reminderDocuments = documents
      .filter((document) => document.current && reminderDays(daysUntil(document.expires_on)))
      .map((document) => {
        const vehicle = vehicles.find((entry) => entry.id === document.vehicle_id);
        return {
          vehicle: vehicle?.registration_number ?? '',
          type: document.type,
          expires_on: document.expires_on,
          days: daysUntil(document.expires_on),
        };
      });
    const licences = drivers
      .filter((driver) => !driver.cancelled && reminderDays(daysUntil(driver.licence_expiry)))
      .map((driver) => ({
        driver: driver.name,
        expires_on: driver.licence_expiry,
        days: daysUntil(driver.licence_expiry),
      }));
    const services = servicePlans
      .filter((plan) => !plan.cancelled && plan.status !== 'ok')
      .map((plan) => ({
        vehicle: plan.vehicle.registration_number,
        plan: plan.name,
        due_on: plan.due_on,
        due_mileage: plan.due_mileage,
        status: plan.status,
      }));
    return json(res, 200, {
      reminders: {
        documents: canManageVehicles(token) ? reminderDocuments : [],
        licences: canManageVehicles(token) ? licences : [],
        services,
        parts: vehicleParts
          .filter((part) => !part.cancelled && !part.replaced && part.status !== 'ok')
          .map((part) => ({
            vehicle: part.vehicle.registration_number,
            kind: part.kind,
            position: part.position,
            end_on: part.end_on,
            end_mileage: part.end_mileage,
            status: part.status,
          })),
      },
    });
  }

  if (path === '/vehicle-parts' || path.startsWith('/vehicle-parts/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canEnterTrips(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && path === '/vehicle-parts') {
      return json(res, 200, { vehicle_parts: vehicleParts });
    }
    if (req.method === 'POST' && path === '/vehicle-parts') {
      const vehicle = vehicles.find((entry) => entry.id === body.vehicle);
      if (!vehicle) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { vehicle: ['Choose a vehicle.'] },
        });
      }
      const created = {
        id: `01JPRT${String(vehicleParts.length).padStart(20, '0')}`,
        vehicle: {
          id: vehicle.id,
          registration_number: vehicle.registration_number,
          current_mileage: vehicle.current_mileage,
        },
        kind: String(body.kind ?? 'tyre'),
        fitted_on: String(body.fitted_on ?? ''),
        fitted_mileage: Number(body.fitted_mileage ?? 0),
        position: String(body.position ?? ''),
        life_km: Number(body.life_km ?? 0),
        life_months: Number(body.life_months ?? 0),
        end_on: '2026-12-24',
        end_mileage: 0,
        status: 'ok',
        replaced: false,
        replaced_by: null,
        cancelled: false,
        cancellation_reason: null,
      };
      refreshPart(created);
      vehicleParts = [...vehicleParts, created];
      return json(res, 201, { vehicle_part: created });
    }
    const partReplace = path.match(/^\/vehicle-parts\/([^/]+)\/replace$/);
    if (req.method === 'POST' && partReplace) {
      const part = vehicleParts.find((entry) => entry.id === partReplace[1]);
      if (!part) return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      const created = {
        ...part,
        id: `01JPRT${String(vehicleParts.length).padStart(20, '0')}`,
        fitted_on: String(body.fitted_on ?? ''),
        fitted_mileage: Number(body.fitted_mileage ?? 0),
        position: String(body.position ?? ''),
        life_km: Number(body.life_km ?? 0),
        life_months: Number(body.life_months ?? 0),
        replaced: false,
        replaced_by: null,
        cancelled: false,
        cancellation_reason: null,
      };
      refreshPart(created);
      part.replaced = true;
      part.replaced_by = created.id;
      part.status = 'ok';
      vehicleParts = [...vehicleParts, created];
      return json(res, 201, { vehicle_part: created });
    }
    const partCancel = path.match(/^\/vehicle-parts\/([^/]+)\/cancel$/);
    if (req.method === 'POST' && partCancel) {
      const part = vehicleParts.find((entry) => entry.id === partCancel[1]);
      if (!part) return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      part.cancelled = true;
      part.cancellation_reason = String(body.reason ?? '');
      part.status = 'ok';
      return json(res, 200, { vehicle_part: part });
    }
    const partMatch = path.match(/^\/vehicle-parts\/([^/]+)$/);
    if (req.method === 'GET' && partMatch) {
      const part = vehicleParts.find((entry) => entry.id === partMatch[1]);
      if (!part) return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      return json(res, 200, { vehicle_part: part });
    }
  }

  if (
    path === '/service-type-plans' ||
    path.startsWith('/service-type-plans/') ||
    path === '/service-plans' ||
    path.startsWith('/service-plans/') ||
    path === '/service-records' ||
    path.startsWith('/service-records/')
  ) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canEnterTrips(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && path === '/service-type-plans') {
      return json(res, 200, { service_type_plans: serviceTypePlans });
    }
    if (req.method === 'POST' && path === '/service-type-plans') {
      const type = listItem('vehicle-types', body.vehicle_type);
      if (!type) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { vehicle_type: ['Choose a vehicle type from the list.'] },
        });
      }
      const created = {
        id: `01JSTP${String(serviceTypePlans.length).padStart(20, '0')}`,
        vehicle_type: { id: type.id, name: type.name },
        name: String(body.name ?? ''),
        interval_km: Number(body.interval_km ?? 0),
        interval_months: Number(body.interval_months ?? 0),
        cancelled: false,
        cancellation_reason: null,
      };
      serviceTypePlans = [...serviceTypePlans, created];
      for (const vehicle of vehicles.filter(
        (entry) => entry.vehicle_type.id === type.id && !entry.cancelled,
      )) {
        applyTypePlans(vehicle);
      }
      return json(res, 201, { service_type_plan: created });
    }
    const typeCancel = path.match(/^\/service-type-plans\/([^/]+)\/cancel$/);
    if (req.method === 'POST' && typeCancel) {
      const plan = serviceTypePlans.find((entry) => entry.id === typeCancel[1]);
      if (!plan) return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      plan.cancelled = true;
      plan.cancellation_reason = String(body.reason ?? '');
      return json(res, 200, { service_type_plan: plan });
    }
    if (req.method === 'GET' && path === '/service-plans') {
      return json(res, 200, { service_plans: servicePlans });
    }
    if (req.method === 'POST' && path === '/service-plans') {
      const vehicle = vehicles.find((entry) => entry.id === body.vehicle);
      if (!vehicle) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { vehicle: ['Choose a vehicle.'] },
        });
      }
      const created = {
        id: `01JSPL${String(servicePlans.length).padStart(20, '0')}`,
        vehicle: {
          id: vehicle.id,
          registration_number: vehicle.registration_number,
          current_mileage: vehicle.current_mileage,
        },
        type_plan: null,
        name: String(body.name ?? ''),
        interval_km: Number(body.interval_km ?? 0),
        interval_months: Number(body.interval_months ?? 0),
        started_on: String(body.last_serviced_on ?? ''),
        started_mileage: Number(body.last_serviced_mileage ?? 0),
        last_serviced_on: String(body.last_serviced_on ?? ''),
        last_serviced_mileage: Number(body.last_serviced_mileage ?? 0),
        due_on: String(body.last_serviced_on ?? ''),
        due_mileage: Number(body.last_serviced_mileage ?? 0),
        status: 'ok',
        blocked: false,
        cancelled: false,
        cancellation_reason: null,
      };
      servicePlans = [...servicePlans, created];
      refreshVehicleService(vehicle);
      return json(res, 201, { service_plan: created });
    }
    const planCancel = path.match(/^\/service-plans\/([^/]+)\/cancel$/);
    if (req.method === 'POST' && planCancel) {
      const plan = servicePlans.find((entry) => entry.id === planCancel[1]);
      if (!plan) return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      plan.cancelled = true;
      plan.cancellation_reason = String(body.reason ?? '');
      const vehicle = vehicles.find((entry) => entry.id === plan.vehicle.id);
      if (vehicle) refreshVehicleService(vehicle);
      return json(res, 200, { service_plan: plan });
    }
    if (req.method === 'GET' && path === '/service-records') {
      return json(res, 200, { service_records: serviceRecords });
    }
    if (req.method === 'POST' && path === '/service-records') {
      const plan = servicePlans.find((entry) => entry.id === body.plan);
      if (!plan) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { plan: ['Choose a service plan.'] },
        });
      }
      const created = {
        id: `01JSRC${String(serviceRecords.length).padStart(20, '0')}`,
        vehicle: { id: plan.vehicle.id, registration_number: plan.vehicle.registration_number },
        plan: { id: plan.id, name: plan.name },
        serviced_on: String(body.serviced_on ?? ''),
        mileage: Number(body.mileage ?? 0),
        work_done: String(body.work_done ?? ''),
        cancelled: false,
        cancellation_reason: null,
      };
      serviceRecords = [...serviceRecords, created];
      plan.last_serviced_on = created.serviced_on;
      plan.last_serviced_mileage = created.mileage;
      const vehicle = vehicles.find((entry) => entry.id === plan.vehicle.id);
      if (vehicle) refreshVehicleService(vehicle);
      return json(res, 201, { service_record: created });
    }
    const recordMatch = path.match(/^\/service-records\/([^/]+)$/);
    if (recordMatch) {
      const record = serviceRecords.find((entry) => entry.id === recordMatch[1]);
      if (!record) return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      if (req.method === 'GET') return json(res, 200, { service_record: record });
    }
    const recordCancel = path.match(/^\/service-records\/([^/]+)\/cancel$/);
    if (req.method === 'POST' && recordCancel) {
      const record = serviceRecords.find((entry) => entry.id === recordCancel[1]);
      if (!record) return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      record.cancelled = true;
      record.cancellation_reason = String(body.reason ?? '');
      return json(res, 200, { service_record: record });
    }
  }

  if (path === '/incidents' || path.startsWith('/incidents/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canEnterTrips(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && path === '/incidents') {
      const vehicle = url.searchParams.get('vehicle');
      const listed = vehicle
        ? incidents.filter((entry) => entry.vehicle.id === vehicle)
        : incidents;
      return json(res, 200, { incidents: listed });
    }
    const incidentMatch = path.match(/^\/incidents\/([^/]+)$/);
    if (req.method === 'GET' && incidentMatch) {
      const incident = incidents.find((entry) => entry.id === incidentMatch[1]);
      if (!incident) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      return json(res, 200, { incident });
    }
    if (req.method === 'POST' && path === '/incidents') {
      const vehicle = vehicles.find((entry) => entry.id === body.vehicle);
      const driver = drivers.find((entry) => entry.id === body.driver);
      if (!vehicle || !driver) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { vehicle: ['Choose a vehicle.'] },
        });
      }
      const fileIds = Array.isArray(body.files) ? body.files : [];
      const incidentFiles = fileIds
        .map((id) => files.find((entry) => entry.id === id))
        .filter(Boolean)
        .map((file) => ({ id: file.id, original_name: file.original_name }));
      let fine = null;
      if (body.fine) {
        const issuedBy = String(body.fine.issued_by ?? 'police');
        let supplierName = issuedBy === 'court' ? 'Court' : 'Police';
        if (issuedBy === 'other') {
          const named = listItem('suppliers', body.fine.supplier);
          supplierName = named?.name ?? String(body.fine.supplier_name ?? 'Other party');
        }
        const photo = files.find((entry) => entry.id === body.fine.photo);
        fine = {
          amount: Number(body.fine.amount ?? 0),
          issued_by: issuedBy,
          supplier: { id: '01JSUPFINE000000000000000', name: supplierName },
          photo: {
            id: photo?.id ?? String(body.fine.photo ?? ''),
            original_name: photo?.original_name ?? 'fine.pdf',
          },
          status: 'open',
          close_details: null,
          expense: {
            id: `01JEXPFINE${String(incidents.length).padStart(16, '0')}`,
            amount: 0,
            cancelled: false,
          },
        };
      }
      const created = {
        id: `01JINC${String(incidents.length).padStart(20, '0')}`,
        date: String(body.date ?? ''),
        vehicle: { id: vehicle.id, registration_number: vehicle.registration_number },
        driver: { id: driver.id, name: driver.name },
        place: String(body.place ?? ''),
        description: String(body.description ?? ''),
        police_station: String(body.police_station ?? ''),
        files: incidentFiles,
        fine,
        claim: body.claim ? { status: 'open' } : null,
        cancelled: false,
        cancellation_reason: null,
      };
      incidents = [...incidents, created];
      return json(res, 201, { incident: created });
    }
    const payMatch = path.match(/^\/incidents\/([^/]+)\/fine\/pay$/);
    if (req.method === 'POST' && payMatch) {
      const incident = incidents.find((entry) => entry.id === payMatch[1]);
      if (!incident?.fine) {
        return json(res, 409, {
          message: 'This incident has no fine.',
          code: 'conflict',
          errors: {},
        });
      }
      incident.fine.status = 'paid';
      if (incident.fine.expense) incident.fine.expense.amount = incident.fine.amount;
      return json(res, 200, { incident });
    }
    const courtMatch = path.match(/^\/incidents\/([^/]+)\/fine\/court$/);
    if (req.method === 'POST' && courtMatch) {
      const incident = incidents.find((entry) => entry.id === courtMatch[1]);
      if (!incident?.fine) {
        return json(res, 409, {
          message: 'This incident has no fine.',
          code: 'conflict',
          errors: {},
        });
      }
      incident.fine.status = 'court_appearance_needed';
      return json(res, 200, { incident });
    }
    const closeMatch = path.match(/^\/incidents\/([^/]+)\/fine\/close$/);
    if (req.method === 'POST' && closeMatch) {
      const incident = incidents.find((entry) => entry.id === closeMatch[1]);
      if (!incident?.fine) {
        return json(res, 409, {
          message: 'This incident has no fine.',
          code: 'conflict',
          errors: {},
        });
      }
      incident.fine.status = 'closed_without_payment';
      incident.fine.close_details = String(body.details ?? '');
      return json(res, 200, { incident });
    }
    const claimedMatch = path.match(/^\/incidents\/([^/]+)\/claim\/claimed$/);
    if (req.method === 'POST' && claimedMatch) {
      const incident = incidents.find((entry) => entry.id === claimedMatch[1]);
      if (!incident?.claim) {
        return json(res, 409, {
          message: 'This incident has no claim.',
          code: 'conflict',
          errors: {},
        });
      }
      incident.claim.status = 'claimed';
      return json(res, 200, { incident });
    }
    const claimPaidMatch = path.match(/^\/incidents\/([^/]+)\/claim\/paid$/);
    if (req.method === 'POST' && claimPaidMatch) {
      const incident = incidents.find((entry) => entry.id === claimPaidMatch[1]);
      if (!incident?.claim) {
        return json(res, 409, {
          message: 'This incident has no claim.',
          code: 'conflict',
          errors: {},
        });
      }
      incident.claim.status = 'got_paid';
      return json(res, 200, { incident });
    }
    const refuseMatch = path.match(/^\/incidents\/([^/]+)\/claim\/refuse$/);
    if (req.method === 'POST' && refuseMatch) {
      const incident = incidents.find((entry) => entry.id === refuseMatch[1]);
      if (!incident?.claim) {
        return json(res, 409, {
          message: 'This incident has no claim.',
          code: 'conflict',
          errors: {},
        });
      }
      incident.claim.status = 'refused';
      return json(res, 200, { incident });
    }
    const cancelMatch = path.match(/^\/incidents\/([^/]+)\/cancel$/);
    if (req.method === 'POST' && cancelMatch) {
      const incident = incidents.find((entry) => entry.id === cancelMatch[1]);
      if (!incident) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      incident.cancelled = true;
      incident.cancellation_reason = String(body.reason ?? '');
      if (incident.fine?.expense) incident.fine.expense.cancelled = true;
      return json(res, 200, { incident });
    }
  }

  if (path === '/repairs' || path.startsWith('/repairs/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canEnterTrips(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && path === '/repairs') {
      return json(res, 200, { repairs });
    }
    const repairMatch = path.match(/^\/repairs\/([^/]+)$/);
    if (req.method === 'GET' && repairMatch) {
      const repair = repairs.find((entry) => entry.id === repairMatch[1]);
      if (!repair) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      return json(res, 200, { repair });
    }
    if (req.method === 'POST' && path === '/repairs') {
      const vehicle = vehicles.find((entry) => entry.id === body.vehicle);
      const garage = listItem('garages', body.garage);
      if (!vehicle || !garage) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { vehicle: ['Choose a vehicle.'] },
        });
      }
      vehicle.status = 'under_repair';
      const created = {
        id: `01JREP${String(repairs.length).padStart(20, '0')}`,
        vehicle: {
          id: vehicle.id,
          registration_number: vehicle.registration_number,
          status: vehicle.status,
        },
        garage: { id: garage.id, name: garage.name },
        started_on: String(body.started_on ?? ''),
        ended_on: null,
        work_done: String(body.work_done ?? ''),
        parts: String(body.parts ?? ''),
        open: true,
        closed: false,
        cancelled: false,
        cancellation_reason: null,
        invoices: [],
      };
      repairs = [...repairs, created];
      return json(res, 201, { repair: created });
    }
    const closeMatch = path.match(/^\/repairs\/([^/]+)\/close$/);
    if (req.method === 'POST' && closeMatch) {
      const repair = repairs.find((entry) => entry.id === closeMatch[1]);
      if (!repair) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      const vehicle = vehicles.find((entry) => entry.id === repair.vehicle.id);
      if (vehicle) vehicle.status = 'available';
      repair.open = false;
      repair.closed = true;
      repair.ended_on = String(body.ended_on ?? '');
      repair.vehicle.status = 'available';
      return json(res, 200, { repair });
    }
    const cancelMatch = path.match(/^\/repairs\/([^/]+)\/cancel$/);
    if (req.method === 'POST' && cancelMatch) {
      const repair = repairs.find((entry) => entry.id === cancelMatch[1]);
      if (!repair) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      if (repair.open) {
        const vehicle = vehicles.find((entry) => entry.id === repair.vehicle.id);
        if (vehicle) vehicle.status = 'available';
        repair.vehicle.status = 'available';
      }
      repair.open = false;
      repair.cancelled = true;
      repair.cancellation_reason = String(body.reason ?? '');
      return json(res, 200, { repair });
    }
  }

  if (path === '/reports/lookups' || path.startsWith('/reports/')) {
    if (!token) {
      return json(res, 401, { message: 'Unauthenticated.', code: 'unauthenticated', errors: {} });
    }
    if (!canViewReports(token)) {
      return json(res, 403, {
        message: 'This action is unauthorized.',
        code: 'forbidden',
        errors: {},
      });
    }
    if (req.method === 'GET' && path === '/reports/exports') {
      return json(res, 200, { exports: reportExports });
    }
    if (req.method === 'POST' && path === '/reports/exports') {
      const item = {
        id: `01JEXPORT${String(reportExports.length + 1).padStart(16, '0')}`,
        report: String(body.report ?? 'fleet'),
        format: body.format === 'pdf' ? 'pdf' : 'xlsx',
        include_charts: Boolean(body.include_charts),
        from: String(body.from ?? ''),
        to: String(body.to ?? ''),
        vehicle: body.vehicle ?? null,
        group: body.group ?? null,
        driver: body.driver ?? null,
        status: 'ready',
        original_name: `${body.report ?? 'fleet'}.${body.format === 'pdf' ? 'pdf' : 'xlsx'}`,
        failure_message: null,
        ready_at: '2026-12-24T10:00:00+05:30',
        expires_at: '2027-01-23T10:00:00+05:30',
      };
      reportExports = [item, ...reportExports];
      return json(res, 202, { export: item });
    }
    const exportFile = path.match(/^\/reports\/exports\/([^/]+)\/file$/);
    if (req.method === 'GET' && exportFile) {
      const item = reportExports.find((entry) => entry.id === exportFile[1]);
      if (!item || item.status !== 'ready') {
        return json(res, 409, {
          message: 'This export is not ready.',
          code: 'conflict',
          errors: {},
        });
      }
      const pdf = item.format === 'pdf';
      res.writeHead(200, {
        'Content-Type': pdf
          ? 'application/pdf'
          : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'Content-Disposition': `attachment; filename="${item.original_name}"`,
        'X-Request-Id': '01JABCDEFGHJKMNPQRSTVWXYZ0',
      });
      res.end(pdf ? '%PDF-1.4 report export' : 'PK report export');
      return;
    }
    const exportShow = path.match(/^\/reports\/exports\/([^/]+)$/);
    if (req.method === 'GET' && exportShow) {
      const item = reportExports.find((entry) => entry.id === exportShow[1]);
      if (!item) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      return json(res, 200, { export: item });
    }
    if (req.method === 'GET' && path === '/reports/lookups') {
      return json(res, 200, {
        vehicles: [reportVehicle],
        groups: [reportVehicle.group],
        drivers: [reportDriver],
      });
    }
    if (req.method === 'GET' && path === '/reports/fleet') {
      const report = summaryReport(url);
      if (report.error) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { from: ['The from field is required.'] },
        });
      }
      return json(res, 200, { report });
    }
    if (req.method === 'GET' && path === '/reports/vehicles') {
      const meta = reportPeriodFrom(url);
      if (meta.error) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { from: ['The from field is required.'] },
        });
      }
      return json(res, 200, {
        report: {
          ...meta,
          vehicles: [
            {
              ...reportVehicle,
              current: reportFigures(),
              previous: emptyFigures(),
            },
          ],
        },
      });
    }
    const vehicleReport = path.match(/^\/reports\/vehicles\/([^/]+)$/);
    if (req.method === 'GET' && vehicleReport) {
      if (vehicleReport[1] !== reportVehicle.id) {
        return json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
      }
      const report = summaryReport(url, {
        id: reportVehicle.id,
        registration_number: reportVehicle.registration_number,
      });
      if (report.error) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { from: ['The from field is required.'] },
        });
      }
      return json(res, 200, { report });
    }
    if (req.method === 'GET' && path === '/reports/groups') {
      const meta = reportPeriodFrom(url);
      if (meta.error) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { from: ['The from field is required.'] },
        });
      }
      return json(res, 200, {
        report: {
          ...meta,
          groups: [
            {
              id: reportVehicle.group.id,
              name: reportVehicle.group.name,
              current: reportFigures(),
              previous: emptyFigures(),
            },
          ],
        },
      });
    }
    if (req.method === 'GET' && path === '/reports/drivers') {
      const meta = reportPeriodFrom(url);
      if (meta.error) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { from: ['The from field is required.'] },
        });
      }
      return json(res, 200, {
        report: {
          ...meta,
          drivers: [
            {
              id: reportDriver.id,
              name: reportDriver.name,
              current: { trip_count: 1, kilometres: 40 },
              previous: { trip_count: 0, kilometres: 0 },
              entries: {
                trips: [reportTrip],
                incidents: [
                  {
                    id: '01JINCREPORT000000000000',
                    date: '2026-12-12',
                    vehicle: reportVehicle.id,
                    driver: reportDriver.id,
                    place: 'Galle Road',
                    description: 'Minor bump',
                    fine_status: 'open',
                    fine_amount: 250000,
                    claim_status: 'open',
                    cancelled: false,
                  },
                ],
              },
              separate: { cancelled_trips: [], cancelled_incidents: [] },
            },
          ],
        },
      });
    }
    if (req.method === 'GET' && path === '/reports/fuel') {
      const meta = reportPeriodFrom(url);
      if (meta.error) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { from: ['The from field is required.'] },
        });
      }
      return json(res, 200, {
        report: {
          ...meta,
          current: { unusual_count: 1 },
          previous: { unusual_count: 0 },
          fills: [
            {
              id: '01JFUELUNUSUAL000000000001',
              date: '2026-12-14',
              vehicle: reportVehicle.id,
              registration_number: reportVehicle.registration_number,
              litres: '40.00',
              km_per_litre: '5.00',
              cancelled: false,
            },
          ],
          separate: { cancelled_fills: [] },
        },
      });
    }
    if (req.method === 'GET' && path === '/reports/renewals') {
      const meta = reportPeriodFrom(url);
      if (meta.error) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { from: ['The from field is required.'] },
        });
      }
      return json(res, 200, {
        report: {
          as_of: '2026-12-24',
          period: meta.period,
          filters: meta.filters,
          current: { expiring_7: 1, expiring_14: 0, expiring_30: 0, due_count: 1 },
          documents: [
            {
              id: '01JDOCSOON0000000000000001',
              registration_number: reportVehicle.registration_number,
              type: 'insurance',
              number: 'INS-SOON',
              expires_on: '2026-12-30',
              expiry_status: 'expiring_7',
            },
          ],
        },
      });
    }
    if (req.method === 'GET' && path === '/reports/use') {
      const meta = reportPeriodFrom(url);
      if (meta.error) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { from: ['The from field is required.'] },
        });
      }
      return json(res, 200, {
        report: {
          ...meta,
          current: { used_days: 2, idle_days: 5, under_repair_days: 2 },
          previous: { used_days: 0, idle_days: 7, under_repair_days: 0 },
          vehicles: [
            {
              id: reportVehicle.id,
              registration_number: reportVehicle.registration_number,
              used_days: 2,
              idle_days: 5,
              under_repair_days: 2,
            },
          ],
        },
      });
    }
    if (req.method === 'GET' && path === '/reports/expenses') {
      const meta = reportPeriodFrom(url);
      if (meta.error) {
        return json(res, 422, {
          message: 'The given data was invalid.',
          code: 'validation_failed',
          errors: { from: ['The from field is required.'] },
        });
      }
      return json(res, 200, {
        report: {
          ...meta,
          current: {
            expense_with_invoice_cents: 100000,
            expense_without_invoice_cents: 375050,
            expense_invoice_difference_cents: -275050,
            expense_total_cents: 475050,
          },
          previous: {
            expense_with_invoice_cents: 0,
            expense_without_invoice_cents: 0,
            expense_invoice_difference_cents: 0,
            expense_total_cents: 0,
          },
          categories: [
            {
              id: '01JCATPARK000000000000000',
              name: 'Parking',
              expense_with_invoice_cents: 100000,
              expense_without_invoice_cents: 250000,
              expense_invoice_difference_cents: -150000,
              expense_total_cents: 350000,
            },
            {
              id: '01JCATFUEL000000000000000',
              name: 'Fuel',
              expense_with_invoice_cents: 0,
              expense_without_invoice_cents: 125050,
              expense_invoice_difference_cents: -125050,
              expense_total_cents: 125050,
            },
          ],
          previous_categories: [],
          entries: {
            expenses: [reportExpenseMissing, reportExpenseWithInvoice, reportFuelExpense],
          },
          missing_invoices: [reportExpenseMissing, reportFuelExpense],
          separate: {
            cancelled_trips: [],
            cancelled_fuel: [],
            cancelled_expenses: [],
            unreviewed_expenses: [],
          },
        },
      });
    }
  }

  json(res, 404, { message: 'Not found.', code: 'not_found', errors: {} });
});

const mockPort = Number(process.env.MOCK_API_PORT ?? '8110');
server.listen(mockPort, '127.0.0.1');
