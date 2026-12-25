# Go-live checklist and pilot

The owner chooses when to go live. The loop does not set `DEPLOY_ENABLED`, add deploy secrets, or merge `develop` into `main`. Server steps are in [deploy.md](deploy.md). Backups are in [backups.md](../05-modules/backups.md). Staff help is on the Help screen.

Dates below are Asia/Colombo.

## Before the first live day

1. The owner finishes the items in [Needed from the owner before the first deploy](deploy.md#needed-from-the-owner-before-the-first-deploy).
2. A super admin signs in and finishes two-step login.
3. An administrator or super admin creates the staff accounts the office will use: administrator, transport manager, clerk and senior manager. There is no sign-up page.
4. An administrator saves lists and settings: vehicle types, groups, fuel types, expense categories, suppliers, garages, reminder days, daily email time and whether the second review step is on.
5. A transport manager adds drivers through the API or Import. Drivers have no login and no staff Drivers screen.
6. A system administrator runs `php artisan fleet:backup-restore-test` and reads `storage/logs/backup-restore.log`.

## Pilot: 10 vehicles for one month

The pilot uses 10 vehicles for one calendar month.

1. The owner names the 10 vehicles. A transport manager creates or imports those vehicles, with current documents.
2. On the first day of the month, start entering trips, fuel, repairs, invoices and expenses for those 10 vehicles only. Other vehicles stay out of the pilot.
3. Each working day:
   - A clerk or transport manager enters the paper book on Trips, including litres and cost when the fill is on the page.
   - A clerk or transport manager saves fuel fills that were not entered with a trip, and attaches missing invoices.
   - A transport manager reviews saved trips and expenses.
   - A transport manager reads Home for today's jobs, missing invoices, vehicles under repair, and document and licence reminders.
4. A senior manager reads Reports for the pilot period, opens a total to the entries behind it, and can export Excel or PDF. A senior manager can view and cannot change records.
5. After the last day of the month, a transport manager reviews every remaining expense in that month, then closes the month on Months.
6. The owner reads the closed-month reports and decides whether the rest of the fleet follows.

Records stay cancelled with a reason and are never deleted. Driver personal details stay with a transport manager.

## After the pilot

The same daily work continues for every vehicle. A transport manager still reviews expenses, closes each month, and a senior manager still reads Reports.
