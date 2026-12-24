# Changelog

## Unreleased

- Invoices and expenses API: one invoice covers many lines and vehicles, lines add up to the total, money is whole cents, a duplicate warns, and an expense without an invoice is saved as Invoice missing (#30).
- Printable paper book: a clerk or transport manager can print one vehicle and date range as a PDF, with trip lines and a fuel section (#29).
- Fuel screens: paper book lines have litres and cost, and can save a fuel fill with the trip. The Fuel screen and the vehicle page list fills per vehicle with km per litre (#28).
- Fuel records API: date, mileage, litres, cost, full tank or not, and card, coupon or cash. Only the last four digits of a card are kept. Km per litre is calculated between full-tank fills. A fill that exceeds the tank, drops km per litre, or goes over a weekly quota is saved with a warning (#27).
- Local staff app, API and test ports are set in env so they do not clash with other projects. Local staff is 3100, local API 8100.
- Unsaved paper book lines stay in the browser for the signed-in person until saved or sign-out. A dropped save is sent again once, without a duplicate trip. The line fields wait until those drafts are loaded so a save is not made with empty fields (#26).
- Paper book entry: choose a vehicle, enter one trip per line, keep problem lines marked, attach the page photo as evidence, and let a transport manager review a saved trip. A clerk can read vehicles, driver names and jobs. The first trip start must match the vehicle current mileage or give a reason (#25).
- Trips API: date, vehicle, driver, start and end mileage, details, official or private, and an optional job. End mileage cannot be lower than start. A start that differs from the last end mileage needs a reason. A retry uses an `Idempotency-Key` header. Correcting a trip rechecks the later trips. The vehicle current mileage follows the latest trip (#24).
- CI squash-merges a green pull request into `develop` even when full-system tests are skipped (#85).
- Import: CSV and Excel templates for vehicles, drivers and documents, preview by row, all-or-nothing save, and undo while unused (#23).
- No driver screens: Drivers stay API-only. The placeholder Drivers menu and help article are removed (#19).
- Job screens: calendar by vehicle and by driver, assign, change and cancel, blocked vehicles show why, and a help article (#22).
- Jobs API: purpose, destination, planned start and end, vehicle and driver. Assignment blocks under-repair vehicles, expired insurance or revenue licence, expired driver licences and double-booking. Missing documents, disposal and cancelled records need a confirmed warning. Overlap is also a database constraint (#21).
- Vehicle documents: registration, insurance, revenue licence and emission test, with renewals kept as history and expiry shown on the vehicle (#20).
- Driver records API: name, contact details, licence number, classes and expiry. Drivers have no login. Personal details need `drivers.manage`. Drivers are cancelled with a reason, never deleted (#18).
- Vehicle screens: list with search and filters, create and edit, a vehicle page with tabs, and a help article (#17).
- Vehicle records API: registration, type, group, fuel type, ownership, status, tank size and mileage. Registration is unique ignoring spaces, hyphens and case. Vehicles are cancelled with a reason, never deleted (#16).
- Project plan, build loop and automated tests.
- API skeleton: one error format, request ids, health check, hidden from search engines (#1).
- Staff app workspace: Next.js 16, shared components, API client, hidden from search engines (#2).
- Local setup guide for a Mac.
- GitHub setup notes, local Mac notes, and CI reporting when `develop` is red (#56).
- Staff setup docs now that the staff app is in develop (#58).
- Roles, permissions and the super admin command (#3).
- Email sign-in with two-step login (#4).
- User management API (#5).
- Change history (#6).
- OpenAPI document and typed staff API client (#7).
- Staff app sign-in, two-step, password screens and role menu (#8).
- Users screen: list, create, edit, deactivate, reactivate and resend invitation (#9).
- Lists and settings: editable catalogues, reminder days, daily email time and second review step (#10).
- Private file storage: local disk or R2, content-checked uploads, short-lived links (#11).
- Queues through Horizon, a scheduler heartbeat on the health check, and a failed job list for administrators (#12).
- Help centre: JSON articles, search, a ? button on each screen, and a CI check that every screen has an article (#13).
- Full-system tests: start the API and staff app without Docker, then sign in as a super admin, create a clerk, and let the clerk set a password and sign in (#14).
- Deploy from `main`: GitHub builds a package, the server unpacks it, switches a link and reloads. Deploy stays off until `DEPLOY_ENABLED` is `true` (#15).
