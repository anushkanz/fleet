#!/usr/bin/env python3
"""The backlog. `render` writes the milestone docs; `create` makes labels, milestones and issues on GitHub.

Issues are created in this order on an empty repository, so issue numbers equal the position in the list.
`create` is safe to re-run: anything that already exists (same title) is skipped.
"""
import json, pathlib, subprocess, sys

MILESTONES = [
    ("M0 Foundations", "Sign-in, users, roles, history, files, help, tests and deployment (v0.1.0)"),
    ("M1 Vehicles, drivers and jobs", "Vehicle and driver records, documents, job assignment, import (v0.2.0)"),
    ("M2 Paper book and fuel", "Fast trip entry from the paper book and fuel records (v0.3.0)"),
    ("M3 Expenses and reminders", "Invoices, missing invoice reminders, review, month close, repairs (v0.4.0)"),
    ("M4 Reports and go-live", "Management reports, exports, backups, security check (v1.0.0)"),
    ("M5 Fuller control", "Service plans, coupons, incidents, driver time, Sinhala and Tamil (v1.1.0)"),
]

# milestone index, title, areas, size, blocked by (list positions), acceptance criteria
I = [
 (0,"Laravel API skeleton and conventions","api","M",[],["Laravel 13 in `api/` on PostgreSQL and Redis; Pest, Pint and Larastan level 6 pass","All routes under `/api/v1`; one error shape `{message, code, errors}`","`X-Request-Id` on every response and in logs","`X-Robots-Tag: noindex, nofollow` on every response","`GET /api/v1/health` checks the database and Redis"]),
 (0,"Next.js staff app workspace","admin","M",[],["Next.js 16, React 19, TypeScript strict in `admin/apps/admin`; packages `ui`, `api-client`, `config`","ESLint, Prettier, Vitest and build pass","Design tokens as CSS variables","noindex header and meta tag on every page"]),
 (0,"Roles, permissions and the super admin command","api","M",[1],["Roles: super admin, administrator, transport manager, clerk, senior manager","Permissions are seeded, and reviewing expenses is its own permission","`fleet:create-super-admin` creates a super admin from the command line and can be run again for another one","Only a super admin can manage administrators"]),
 (0,"Email sign-in with two-step login","api","M",[3],["Sign in with email and password; no sign-up route and no Google sign-in","Two-step login (TOTP) required for super admin, administrator and senior manager","Set-password and forgot-password links by email, single use, expiring","Sign-in is rate limited; deactivated users cannot sign in","Sign-in, failed sign-in and sign-out are recorded"]),
 (0,"User management API","api","M",[4],["Create a user with name, email and role; the user is emailed a link to set a password","Edit, deactivate, reactivate, resend invitation, reset two-step login","Deactivating ends all sessions","The last active super admin cannot be deactivated or demoted"]),
 (0,"Change history","api","S",[3],["Every business record logs who, when, old value, new value, reason and request ID","Read-only history endpoint, filtered by record, user and date","No route can edit or delete history"]),
 (0,"OpenAPI document and typed client","api,admin","S",[1,2],["OpenAPI is generated from the code into `docs/04-api/openapi.json`","`packages/api-client` types are generated from it","CI fails when either is out of date"]),
 (0,"Staff app sign-in and layout","admin","M",[4,7],["Sign-in, two-step, set-password and forgot-password screens","Session token kept in an httpOnly cookie, never in the browser's storage","Menu shows only what the role may open","Works on a phone and a desktop","Vitest and Playwright tests"]),
 (0,"Users screen","admin","M",[5,8],["List, create, edit, deactivate, reactivate, resend invitation","Only offered to people with permission","Help article"]),
 (0,"Lists and settings","api,admin","M",[8],["Editable lists: vehicle types, vehicle groups, fuel types, expense categories, suppliers and garages","Settings: reminder days, daily email time, second review step on or off","Used list items are switched off, not deleted"]),
 (0,"Private file storage","api,admin","M",[8],["Files go to a private R2 bucket; local disk in development and tests","PDF, JPG, PNG and HEIC up to 20 MB, checked by content","Files open through short-lived links created after a permission check","Shared upload component"]),
 (0,"Queues, scheduler and failed job list","api","S",[3],["Horizon runs the queues","Failed jobs are listed with a retry action for administrators","A scheduler heartbeat is part of the health check"]),
 (0,"Help centre","api,admin,docs","M",[8],["Help articles as JSON in `docs/help`, checked against a schema in CI","Help page with search and a ? button on each screen","CI fails when a screen has no article"]),
 (0,"Full-system tests","e2e","M",[9],["`scripts/e2e-setup.sh` starts the API and staff app without Docker","Playwright journey: super admin from the command line, sign in, create a clerk, clerk sets password and signs in","Runs on every pull request that touches more than one part, and nightly"]),
 (0,"Deploy from main to the Contabo server","ops","M",[8,12],["Same method as blog-interface: GitHub builds a package, the server unpacks it, switches a link and reloads","A push to `main` deploys when the repository variable `DEPLOY_ENABLED` is `true`","Own user, database, Redis database numbers, PHP pool and nginx site; hirednow and the other sites are not touched","Database backup before migrations; automatic roll back when the health check fails","fleet.cyberlab.co.nz serves the staff app; PostgreSQL, Redis and the API are not public","Runbook in `docs/07-operations`"]),

 (1,"Vehicle records API","api","M",[6,10],["Registration number, type, group, fuel type, ownership, status, tank size, current mileage","Registration number is unique, ignoring spaces, hyphens and case","Status: available, in use, under repair, disposed; cancelled with a reason, never deleted"]),
 (1,"Vehicle screens","admin","M",[16],["List with search and filters","Vehicle page with tabs that later issues fill","Help article"]),
 (1,"Driver records API","api","M",[6,10],["Name, contact details, licence number, classes and expiry","Drivers have no login","Personal details visible only with permission"]),
 (1,"No driver screens","admin","S",[18],["Drivers stay API-only. There are no driver screens","The staff app has no Drivers menu or /drivers page"]),
 (1,"Vehicle documents and expiry","api,admin","M",[11,17],["Registration, insurance, revenue licence and emission test with number, start date, expiry date and file","Renewing keeps the old document as history","Expired, expiring in 30, 14 and 7 days shown on the vehicle"]),
 (1,"Jobs and assignment rules API","api","M",[16,18,20],["Job with purpose, destination, planned start and end, vehicle and driver","Blocks a vehicle that is under repair, already booked, or has expired insurance or revenue licence","Blocks a driver who is already booked or has an expired licence","Overlap is enforced by the database, so two people cannot double-book"]),
 (1,"Job calendar and assignment screens","admin","M",[21],["Calendar by vehicle and by driver","Assign, change and cancel with a reason","Blocked vehicles show why"]),
 (1,"Import vehicles, drivers and documents","api,admin","M",[17,19,20],["Spreadsheet templates to download","A preview lists every problem by row before anything is saved","An import is all or nothing and can be undone while unused"]),

 (2,"Trips and mileage rules API","api","M",[21],["Date, vehicle, driver, start and end mileage, details, official or private, optional job","End mileage cannot be lower than start mileage","Start mileage that differs from the last end mileage needs a reason: missing page, replaced meter or other","Saving a page is all or nothing and safe to retry","Correcting an old trip rechecks the next one"]),
 (2,"Paper book entry screen","admin","M",[24],["Choose a vehicle; the last end mileage fills in","One line per trip, keyboard only, in the order of the paper page","Problem lines are marked without stopping the rest","Photo of the page can be attached"]),
 (2,"Keep unsaved lines when the connection drops","admin","S",[25],["Lines are kept in the browser until saved, separately for each user","Sent again once, without duplicates","Cleared at sign-out"]),
 (2,"Fuel records API","api","M",[24],["Date, mileage, litres, cost, full tank or not, method: card, coupon or cash","Only the last four digits of a card are kept","Km per litre is calculated between two full-tank fills","Warns when litres exceed the tank size or use is unusual","Optional weekly quota per vehicle"]),
 (2,"Fuel screens","admin","S",[25,27],["Litres and cost columns in paper book entry","Fuel list per vehicle with km per litre"]),
 (2,"Printable paper book page","api,admin","S",[25],["PDF page with driver name, litres and cost columns, matching the entry screen"]),

 (3,"Invoices and expenses API","api","M",[11,16],["One invoice covers many lines and vehicles; lines must add up to the total","Money kept as whole cents in LKR","Same supplier, number and amount gives a duplicate warning","No invoice: saved as Invoice missing and the payment still goes through"]),
 (3,"Link fuel costs to expenses","api","S",[27,30],["A fuel cost creates one expense, never two","Changing the fuel record changes its expense until it is reviewed"]),
 (3,"Expense and invoice screens","admin","M",[30],["Entry with attachments and split lines","Missing invoice list with upload"]),
 (3,"Expense review and second step","api,admin","M",[32],["Reviewer sees the invoice beside the entry","Clerks can correct their entries only until reviewed","The second step is a setting and applies to new expenses only","Entered and reviewed by the same person can be filtered"]),
 (3,"Month close","api,admin","M",[33],["Transport manager closes a month","Later changes need a reason and are listed for senior managers"]),
 (3,"Repairs and garage bills","api,admin","M",[32],["Dates, garage, work done, parts and linked expenses","An open repair makes the vehicle unavailable"]),
 (3,"Reminders and the daily email","api","M",[12,20,30],["Daily check at the set time, Asia/Colombo","Missing invoices are repeated every day until added","Expiring documents and licences at 30, 14 and 7 days","A failed email is retried and shown in the failed job list","One email per person per day"]),
 (3,"Home page","admin","S",[36],["Today's jobs, reminders, missing invoices and vehicles under repair","Senior managers start on Reports"]),

 (4,"Report figures API","api","M",[31,35],["Fleet summary, vehicle, group, driver and expense reports","Filter by vehicle, group, driver and period, compared with the previous period","Missing invoices shown separately","Totals equal the sum of the entries behind them, proved by tests"]),
 (4,"Report screens","admin","M",[38],["Charts and tables; a total opens the entries and invoices behind it","Senior managers can view but not change"]),
 (4,"Excel and PDF export","api,admin","M",[39],["Every report exports to Excel and PDF with the same figures","Large exports run in the background"]),
 (4,"Backups and restore test","ops","M",[15],["Daily encrypted backup to a separate R2 account the app cannot delete from","Restore script and a logged restore test"]),
 (4,"Security and data protection check","api,admin,ops","M",[40,41],["Every route has a permission test for every role","Dependency audit in CI","Driver data export and removal steps documented"]),
 (4,"Go-live checklist and user guide","docs","S",[42],["Pilot plan: 10 vehicles for one month","Help articles cover every screen"]),

 (5,"Service plans by mileage and date","api,admin","M",[35,36],["Interval by km and months, whichever comes first","Due and overdue services in reminders"]),
 (5,"Tyres and batteries","api,admin","S",[35],["Fitted date, mileage, position and life"]),
 (5,"Coupon stock","api,admin","M",[31],["Buy, issue, use and return","Cost counts once, when used"]),
 (5,"Accidents, claims and fines","api,admin","M",[32],["Incident with files, claim and fine status","Shown on the vehicle and driver"]),
 (5,"Driver leave, overtime and allowances","api,admin","M",[22],["Leave blocks assignment","Overtime and allowance totals per driver"]),
 (5,"Hired and donor-owned vehicles, disposal","api,admin","S",[32],["Hire dates and rates; disposal details"]),
 (5,"Fuel, renewals and vehicle use reports","api,admin","M",[39,46],["Unusual fuel use, renewals due, days used, idle and under repair"]),
 (5,"Sinhala and Tamil screens","admin","M",[39],["Language chosen per user","Translations reviewed by a native speaker"]),
]
COMMON = "Out of scope: anything not listed above. New ideas become new issues."
LABELS = {"type:feature":"1f6feb","type:error":"d73a4a","area:api":"5319e7","area:admin":"0e8a16","area:docs":"c5def5","area:e2e":"bfd4f2","area:ops":"6a737d","size:S":"e4e669","size:M":"d4c5f9","agent-ready":"0e8a16","in-progress":"fbca04","needs-decision":"d93f0b","hold":"b60205"}

def body(n):
    m, title, areas, size, deps, crit = I[n-1]
    out = ["## Acceptance criteria", ""] + [f"- [ ] {c}" for c in crit]
    out += ["", "## Parts touched", "", ", ".join(f"`{a}`" for a in areas.split(",")), "", "## Depends on", ""]
    out += [("Blocked by: " + ", ".join(f"#{d}" for d in deps)) if deps else "Nothing"]
    out += ["", "## Done when", "", "Tests written and passing, CI green, module doc and changelog updated, help article updated when a screen changes.", "", COMMON]
    return "\n".join(out)

def render():
    root = pathlib.Path(__file__).resolve().parents[2] / "docs/01-plan"
    for mi, (name, desc) in enumerate(MILESTONES):
        rows = [f"# {name}", "", desc, "", "Generated from `scripts/github/issues.py`. Edit that file, then run it with `render`.", "", "| Issue | Title | Area | Size | Blocked by |", "| --- | --- | --- | --- | --- |"]
        items = [(n, i) for n, i in enumerate(I, 1) if i[0] == mi]
        rows += [f"| #{n} | {i[1]} | {i[2].replace(',', ', ')} | {i[3]} | {', '.join('#%d' % d for d in i[4]) or 'none'} |" for n, i in items]
        for n, i in items:
            rows += ["", f"## #{n} {i[1]}", ""] + [f"- {c}" for c in i[5]]
        (root / "milestones" / f"{name.split()[0]}.md").write_text("\n".join(rows) + "\n")
    road = ["# Roadmap", "", "| Milestone | Delivers | Issues |", "| --- | --- | --- |"]
    road += [f"| [{n}](milestones/{n.split()[0]}.md) | {d} | {sum(1 for i in I if i[0] == k)} |" for k, (n, d) in enumerate(MILESTONES)]
    road += ["", "GPS tracking and a link to accounting software come after M5 and have no issues yet."]
    (root / "roadmap.md").write_text("\n".join(road) + "\n")

def gh(path, method="GET", data=None):
    cmd = ["gh", "api", "-X", method, path] + (["--input", "-"] if data else [])
    r = subprocess.run(cmd, input=json.dumps(data) if data else None, capture_output=True, text=True)
    if r.returncode: raise SystemExit(f"{method} {path}: {r.stderr or r.stdout}")
    return json.loads(r.stdout) if r.stdout.strip() else None

def create(repo):
    have = {l["name"] for l in gh(f"repos/{repo}/labels?per_page=100")}
    for name, color in LABELS.items():
        if name not in have: gh(f"repos/{repo}/labels", "POST", {"name": name, "color": color})
    ms = {m["title"]: m["number"] for m in gh(f"repos/{repo}/milestones?state=all&per_page=100")}
    for name, desc in MILESTONES:
        if name not in ms: ms[name] = gh(f"repos/{repo}/milestones", "POST", {"title": name, "description": desc})["number"]
    titles = {i["title"]: i["number"] for i in gh(f"repos/{repo}/issues?state=all&per_page=100")}
    for n, (m, title, areas, size, deps, crit) in enumerate(I, 1):
        if title in titles: continue
        got = gh(f"repos/{repo}/issues", "POST", {"title": title, "body": body(n), "milestone": ms[MILESTONES[m][0]],
              "labels": ["type:feature", f"size:{size}", "agent-ready"] + [f"area:{a}" for a in areas.split(",")]})["number"]
        if got != n: raise SystemExit(f"'{title}' became #{got}, expected #{n}: 'Blocked by' links would be wrong. Stopped.")
        print(f"#{got} {title}")

if __name__ == "__main__":
    for n, i in enumerate(I, 1): assert all(d < n for d in i[4]), f"#{n} depends on a later issue"
    if sys.argv[1:] == ["render"]: render()
    elif len(sys.argv) == 3 and sys.argv[1] == "create": create(sys.argv[2])
    else: sys.exit("usage: issues.py render | create <owner>/<repo>")
