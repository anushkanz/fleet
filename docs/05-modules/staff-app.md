# Staff app

`admin/` is a pnpm workspace run with Turborepo.

| Folder | Holds |
| --- | --- |
| `apps/admin` | The Next.js app |
| `packages/ui` | Buttons, fields, file upload and notices. Colours and fonts are only in `src/tokens.css` |
| `packages/api-client` | Calls the API from the server side, turns its errors into one `ApiError`, and exports types generated from the OpenAPI document |
| `packages/config` | Shared TypeScript and ESLint settings |

- The browser never calls the API. Pages and actions on the Next.js server do.
- Every address sends `X-Robots-Tag: noindex` and pages carry the robots meta tag.
- `localStorage` and `sessionStorage` are blocked by ESLint, except the paper book helper that keeps unsaved trip lines for the signed-in user. The session token never goes there.
- `next build` makes a `standalone` folder, which is what the server runs.

## Sign-in and layout

| Screen | Path | Purpose |
| --- | --- | --- |
| Sign in | `/sign-in` | Email and password |
| Two-step | `/two-step` | First-time setup or the authenticator code |
| Forgot password | `/forgot-password` | Ask for a set-password link |
| Set password | `/set-password` | Set a password from that link |
| Account | `/account` | Name, email, role and language |
| Home | `/` | Fleet status, vehicle board, today's jobs, reminders, missing invoices and vehicles under repair |
| Users | `/users` | List, create, edit, deactivate, reactivate and resend an invitation |
| Create user | `/users/new` | Invite a user |
| Edit user | `/users/{id}` | Change a user, or deactivate and reactivate |
| Lists | `/lists` | Edit vehicle types, groups, fuel types, expense categories, suppliers and garages |
| Settings | `/settings` | Reminder days, daily email time and the second review step |
| Vehicles | `/vehicles` | List vehicles with search and filters |
| Create vehicle | `/vehicles/new` | Add a vehicle |
| Vehicle | `/vehicles/{id}` | Vehicle page with Details and Documents tabs |
| Import | `/import` | Download templates, preview a spreadsheet, import and undo |
| Jobs | `/jobs` | Calendar by vehicle and by driver, and driver leave |
| Assign job | `/jobs/new` | Assign a job |
| Job | `/jobs/{id}` | Change or cancel a job |
| Trips | `/trips` | Paper book entry: choose a vehicle, enter one line per trip, attach the page photo |
| Trip | `/trips/{id}` | Open a saved trip, correct it until review, and let a transport manager review it |
| Fuel | `/fuel` | List fuel fills for a vehicle, with km per litre |
| Repairs | `/repairs` | Open a repair and list saved repairs |
| Repair | `/repairs/{id}` | Close or cancel a repair and add a garage bill |
| Services | `/services` | Set default and vehicle service plans and record a service |
| Service record | `/services/{id}` | Open or cancel a service record |
| Tyres | `/tyres` | Fit a tyre or battery and list saved items |
| Tyre or battery | `/tyres/{id}` | Open, replace or cancel a tyre or battery |
| Incidents | `/incidents` | Record an incident with files, a fine and a claim |
| Incident | `/incidents/{id}` | Change fine or claim status, or cancel an incident |
| Expenses | `/expenses` | Enter an expense and attach a missing invoice |
| Expense | `/expenses/{id}` | Open an expense, see the invoice beside it, and let a transport manager review it |
| Invoices | `/invoices` | List invoices |
| Enter invoice | `/invoices/new` | Enter an invoice with split lines and a file |
| Invoice | `/invoices/{id}` | Open an invoice, its lines and the attached file |
| Months | `/months` | Close or reopen a month, and see later changes |
| Reports | `/reports` | Fleet summary with a graph, table and entries behind each total |
| Vehicle reports | `/reports/vehicles` | The same figures for each vehicle |
| Vehicle report | `/reports/vehicles/{id}` | Figures, graph and entries for one vehicle |
| Group reports | `/reports/groups` | The same figures for each vehicle group |
| Driver reports | `/reports/drivers` | Trip count, kilometres, fines and incidents for each driver |
| Expense reports | `/reports/expenses` | Expense totals by category |
| Fuel use report | `/reports/fuel` | Unusual fuel use |
| Renewals due | `/reports/renewals` | Current documents due in 30, 14 or 7 days |
| Vehicle use report | `/reports/use` | Used, idle and under-repair days |
| Translations | `/translations` | Review and change Sinhala and Tamil text. Search and page through every key |
| Help | `/help` | Search the help articles. Each screen has a ? button |
| Account | `/account` | Name, email, role and language |

- The session token is kept in an httpOnly cookie. It never reaches browser storage.
- The menu shows only the screens the role may open, grouped with icons. Empty groups stay hidden. Screens that are not built yet say so.
- On a desktop the menu can collapse to icons. On a phone, Menu opens the same links. The collapsed state is kept in an httpOnly cookie.
- The account menu at the top right shows the signed-in name and email, Account settings and Sign out. Account settings is at `/account` for every signed-in role. Language is chosen there.
- Users, Lists and Settings are offered to a super admin and an administrator. An administrator cannot change an administrator or a super admin.
- Vehicles is offered to a transport manager. The list can be searched and filtered. The vehicle page shows details and documents, including expiry. When a vehicle leaves the fleet, it is cancelled with a reason and stays in the list.
- Import is offered to a transport manager. Templates download as CSV or Excel. Preview lists every problem by row. An unused import can be undone.
- Jobs is offered to a transport manager. The calendar can be shown by vehicle or by driver. Blocked vehicles and drivers show why. Warnings must be confirmed. The Jobs screen can mark a driver on leave or not working, which blocks assignment until the driver is marked working again.
- Trips is offered to a transport manager and a clerk. The screen chooses a vehicle, fills the last end mileage, saves each good line on its own, and keeps the page photo as evidence. Unsaved lines stay in the browser for that user until saved or sign-out. A dropped save is sent again once. A transport manager reviews a saved trip on its page.
- Fuel is offered to a transport manager and a clerk. The screen lists fills for a chosen vehicle, with km per litre. A coupon fill shows the coupon number or code.
- Repairs is offered to a transport manager and a clerk. Opening a repair marks the vehicle under repair. The repair page adds a garage bill, closes the repair, or cancels it.
- Services is offered to a transport manager and a clerk. The screen sets a default plan by vehicle type, a plan on a vehicle, and records a completed service. After the grace period a vehicle cannot be booked.
- Tyres is offered to a transport manager and a clerk. The screen fits a tyre or battery with fitted date, mileage, position and life. The item page replaces it or cancels it. Life is km and months, whichever comes first.
- Incidents is offered to a transport manager and a clerk. The screen records an incident with files. A fine can be paid, moved to court, or closed without payment. A claim can be claimed, then got paid or refused.
- Expenses is offered to a transport manager and a clerk. The screen enters an expense and attaches a missing invoice. The expense page shows the invoice beside the entry. A transport manager reviews each expense there. Both the Expenses and Invoices lists can filter records entered and reviewed by the same person.
- Invoices is offered to a clerk and a senior manager. A clerk enters an invoice with split lines and a file. A senior manager can open invoices.
- Months is offered to a transport manager and a senior manager. A transport manager closes and reopens a month. Both roles see later changes.
- Reports is offered to a transport manager and a senior manager. Each report has a graph and a table. The graph can be bars, columns or a pie. A total opens the entries behind it. Both roles can export Excel or PDF, with or without charts. The export runs in the background. The file can be downloaded on Reports and an email is sent. A senior manager can view reports and cannot change records. Fuel use, renewals due and vehicle use are on the same Reports screens.
- There is no Drivers screen. Drivers stay API-only and are chosen on the job and trip screens.
- Home shows fleet status counts, a vehicle board with registration, group, status, current km and service status, today's jobs, missing invoices and vehicles under repair for a transport manager and a clerk. A transport manager can open Vehicles filtered by a status and can open a vehicle or a job. A clerk sees the counts and board as text. A transport manager also sees document and licence reminders at 30, 14 and 7 days, services in warning, due or overdue, and tyres and batteries near or at the end of life. A clerk sees those services and parts. A senior manager starts on Reports.
- After sign-in, each user can choose English, Sinhala or Tamil on Account settings. The default is English. Signed-out screens stay English. Translations is offered to every role. The screen searches and pages through every key. A change to Sinhala or Tamil text is kept and never deleted.
- The layout works on a phone and a desktop.
- File upload uses the shared field in `@fleet/ui`. Later screens attach files through the staff server.
- Help articles are JSON in `docs/help`, checked against `docs/help/schema.json`. CI fails when an article is invalid or a screen has no article.
- The Help page searches articles. A signed-out visitor sees sign-in, password and help articles. A signed-in person also sees articles for screens their role may open.
- Staff daily work is in [user-guide.md](../07-operations/user-guide.md). The go-live checklist is in [go-live.md](../07-operations/go-live.md).
