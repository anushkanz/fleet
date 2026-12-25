# Business rules

Agreed with the owner. If a task needs a rule that is not here, label the issue `needs-decision` and ask.

## People

| Role | Can | Cannot |
| --- | --- | --- |
| Super admin | Everything an administrator can, and manage administrators | Change trips or expenses |
| Administrator | Users, permissions, lists, settings | Change trips or expenses |
| Transport manager | Vehicles, drivers, jobs, trips, fuel, repairs, documents, expenses; review expenses; close months; view and export reports | Change the history |
| Clerk | Enter trips, fuel, expenses, invoices and repairs; correct them until reviewed | Assign jobs, change vehicles, review expenses |
| Senior manager | View and export reports, open invoices, see the history | Change records |

- Drivers are profiles only. They have no login. There are no driver screens.
- A driver licence is expiring from 30 days before the expiry date, through the expiry date. Dates are Asia/Colombo.
- A driver licence is valid through its expiry date. It is expired only after that date. Vehicle documents follow the same rule.
- This 30-day window is fixed. It is not the reminder days in Settings.
- Accounts are created inside the system. There is no sign-up page and no Google sign-in.
- The first super admin is created from the command line.
- Each signed-in user chooses English, Sinhala or Tamil. The default is English. Signed-out screens stay English.
- Any signed-in user can review and change Sinhala and Tamil text. English stays the source. A change is kept in the history and never deleted.

## Trips

- End mileage is never lower than start mileage.
- Start mileage should equal the vehicle's last end mileage. If not, a reason is required.
- The last end mileage is the end mileage of the vehicle's previous trip. If the vehicle has no earlier trip, the start mileage fills with the vehicle current mileage. If that start is changed, a mismatch reason is required.
- The only mismatch reasons are missing page, replaced meter, or other.
- After a trip is saved or corrected, the vehicle current mileage becomes the end mileage of the vehicle's latest trip.
- A trip can exist without a job. Private use is marked.
- The trip date is a calendar date in Asia/Colombo.
- A job on a trip does not have to use the same vehicle and driver.
- This API saves one trip at a time. A retry uses an `Idempotency-Key` header. The same key returns the first saved trip.
- A clerk and a transport manager can list, create and correct trips.
- A clerk can see vehicles, drivers and jobs that the transport manager created, and cannot edit them. Driver contact and licence details stay with `drivers.manage`.
- Paper book entry is one line per trip. Each good line is saved on its own. A problem line stays on the screen. A photo of the page is kept as evidence on each trip saved from that page.
- A paper book line may also hold litres, cost, fuel mileage, method, full tank or not, the last four digits of a card when paid by card, the coupon number or code when paid by coupon, and a supplier or a new supplier name. When litres and cost are both filled, Save line also saves a standalone fuel fill. The fill is not tied to the trip. If litres and cost are both empty, or only one of them is filled, Save line saves the trip only and does not save a fuel fill.
- Unsaved paper book lines stay in the browser for that signed-in person until they are saved or the person signs out. If a save does not get through, it is sent again once with the same Idempotency-Key.
- After a trip is saved, a notice stays until the transport manager opens that trip and chooses Review. Review clears the notice for the trip and its photo. After review, a clerk cannot correct that trip.
- Trips are cancelled with a reason, never deleted.
- A clerk and a transport manager can print a paper book PDF for one vehicle and a date range. The PDF shows the registration and the date range, then the trip lines with every paper book column, then a fuel section for that vehicle and date range. A fill is not tied to a trip, so trip litres and cost cells stay empty and the fuel amounts are in the fuel section. Cancelled trips and cancelled fills are shown and marked.

## Assignment

- A vehicle that is under repair, already booked, past the service grace period, or has expired insurance or revenue licence cannot be assigned.
- A vehicle with no current insurance or revenue licence can be assigned. The transport manager sees a warning and must confirm. The same person confirms. There is no second approver.
- A disposed vehicle, a cancelled vehicle, or a cancelled driver can be assigned. The transport manager sees a warning and must confirm.
- A driver licence that is expired cannot be assigned. A driver who is already booked cannot be assigned. A driver marked on leave or not working cannot be assigned.
- For now a transport manager only adds or removes whether a driver is on leave or not working. Driver leave dates stay in a separate system. Overtime and allowances wait for a later change.
- A driver marked on leave or not working can be marked working again. A cancelled driver cannot be marked. Drivers are never deleted.
- If one job ends at the same time another starts, that is not a double-booking.
- Planned start and end are dates with times. Times are stored in UTC. Business time is Asia/Colombo.
- One office, one project. The transport manager assigns directly. Warning confirmation is not a second approval step.

## Services

- A service plan is set on each vehicle, and a default can be set by vehicle type. A vehicle can have more than one plan.
- A completed service is a new service record.
- A transport manager and a clerk can set a plan and record a service.
- A service is due when mileage or date comes first.
- A warning starts 7 days or 1000 km ahead, whichever comes first.
- The grace period is 7 days or 1000 km, whichever comes first. After the grace period the vehicle cannot be booked.
- Due, warning and overdue services appear on the daily email, Home and the reminders list.
- Service plans and service records are cancelled with a reason, never deleted.

## Tyres and batteries

- A tyre or battery records fitted date, mileage, position and life.
- Position is stored as entered.
- Life is km and months, whichever comes first.
- A transport manager and a clerk can enter and replace them.
- A replaced item is kept as history.
- A reminder appears 7 days or 1000 km before the end of life, whichever comes first. Near end of life appears in reminders.
- Tyres and batteries are cancelled with a reason, never deleted.

## Repairs

- A repair has a start date, and an end date when it is closed.
- A repair records the vehicle, garage, work done and parts.
- Opening a repair sets the vehicle under repair. Closing it sets the vehicle available.
- A vehicle may have only one open repair, so closing that repair can set the vehicle available.
- A garage bill is an invoice on the existing invoice screens, linked to the repair.
- A transport manager and a clerk can enter a repair or a garage bill.
- A clerk and a transport manager can read garages.
- Repairs are cancelled with a reason, never deleted. Cancelling an open repair sets the vehicle available.
- Repair dates are calendar dates in Asia/Colombo.

## Fuel

- A clerk and a transport manager can list, create and correct fuel records. A clerk can correct a fuel record until it is reviewed.
- A fuel fill stands alone. It is not tied to a trip.
- The fuel date is a calendar date in Asia/Colombo. Mileage is whole km. Cost is whole cents in LKR. Litres may have up to two decimal places.
- A fill records litres, cost, whether the tank was full, and the method: card, coupon or cash.
- A card payment must include the last four digits. Only those four digits are kept.
- A coupon payment stores the coupon number or code. For now a coupon is only that number or code. It does not affect any transaction beyond the usual fuel fill cost. Coupon stock, issue, use and return wait until suppliers are chosen.
- Km per litre after two full-tank fills is `(second mileage − first mileage) ÷ every litre added after the first full tank, including part fills`.
- If litres exceed the tank size, the fill is saved and a warning is shown.
- Unusual use is any drop in km per litre against that vehicle's earlier full-tank fills. The fill is saved and a warning is shown.
- A transport manager may set an optional weekly quota on a vehicle. The week is Monday to Sunday in Asia/Colombo. Going over the quota warns and does not stop the fill.
- Fuel records are cancelled with a reason, never deleted.
- A clerk and a transport manager see the fuel list for a vehicle, with km per litre, on the Fuel screen. A transport manager also sees that list on the vehicle page.

## Incidents

- A transport manager and a clerk can record an incident.
- An incident records the date, vehicle, who was driving, place, description, police station details and files.
- An incident can have only a fine, only a claim, both, or neither.
- A fine starts as Open. From Open it can be paid, or court appearance needed. After court appearance needed it can be paid, or closed without payment with details if the ruling says it does not need to be paid.
- A claim starts as Open, then claimed, then got paid. A claim can be refused only after it is claimed.
- A fine needs a photo of the fine. The fine amount is whole cents in LKR.
- A fine creates an expense with amount 0 before it is paid. When the fine is paid, the expense is updated with the payment. When the fine is closed without payment, the expense is updated to 0, or kept at the current payment value.
- The expense amount is the fine amount. The expense category is Fine.
- If the fine is issued by police, the expense supplier is Police. If it is issued by Court, the supplier is Court. It may also be another party.
- An incident is shown on the vehicle. There is no driver screen. The existing driver report shows each driver's fines and incidents. A transport manager and a senior manager can see that report.
- Incidents are cancelled with a reason, never deleted.
- Incident dates are calendar dates in Asia/Colombo.

## Money

- Every expense needs an invoice. Without one the payment still goes through, but it shows as **Invoice missing** and the transport manager is reminded every day until it is added.
- One invoice can cover several lines and vehicles. Lines add up to the total.
- Same supplier, invoice number and amount: warn.
- An invoice has a supplier, invoice number, invoice date, total and uploaded file. Each line has a vehicle, expense category, description and amount. Lines add up to the total.
- An expense entered on its own has a date, vehicle, expense category, description, amount and supplier. The invoice may be missing.
- Invoice and expense dates are calendar dates in Asia/Colombo.
- A clerk and a transport manager can read expense categories and suppliers.
- A clerk and a transport manager can read garages.
- Invoices and expenses are cancelled with a reason, never deleted.
- A clerk can correct an invoice or expense until it is reviewed.
- Review is on each expense. An expense that is still Invoice missing can be reviewed. The reviewer sees the invoice beside the entry.
- When the second review step is on, it applies to new expenses only, and the transport manager does both reviews.
- The same person can enter, first-review and second-review an expense. The Expenses screen and the Invoices screen can filter records entered and reviewed by the same person.
- A clerk cannot correct an invoice after any of its expenses has been reviewed.
- Fuel is paid by card, coupon or cash. A coupon fill still records litres and cost, and still creates the usual fuel expense. The coupon number or code does not create a second transaction.
- A fuel fill creates one expense, never two. The expense uses a category named Fuel, created if it is missing. The description is the method and litres, for example Cash 40.50 L. The clerk or transport manager chooses or adds the supplier when the fill is saved. The expense starts as Invoice missing.
- Changing a fuel record changes its expense until that expense is reviewed. After review, a later fuel correction leaves the expense unchanged.
- When a fuel fill is cancelled, its expense is cancelled with the same reason.
- The transport manager reviews expenses now. Reviewing is a separate permission, so a higher manager can take it over later.
- After a month is closed, a change needs a reason and is shown to senior managers.
- A month is a calendar month in Asia/Colombo, from the first day to the last day.
- Closing a month covers expenses, invoices, trips and fuel.
- Every expense in that month must be reviewed before the month can be closed. Cancelled expenses are left out. When the second review step was on for an expense, that second review must also be done.
- After close, only the transport manager may still change a trip, fuel fill, invoice or expense dated in that month, and a reason is required.
- A new record dated in a closed month can still be saved by the transport manager, with a reason.
- The transport manager can reopen a closed month. After reopen, the usual entry rules apply again.
- Later changes in a closed month are listed for senior managers.

## Reminders

- The transport manager receives the daily email.
- The daily check runs at the daily email time in Settings, Asia/Colombo.
- If the daily email time has not been saved, the daily check skips sending.
- Missing invoices are listed every day until an invoice is added.
- Document and licence reminders go out at 30, 14 and 7 days before expiry.
- This email uses only those 30, 14 and 7 days. It does not use the reminder days in Settings.
- One email is sent per person per day.
- A failed daily email is retried and shown in the failed job list.

## Import

- Templates are one each for vehicles, drivers and documents. Each template is available as CSV and Excel.
- A spreadsheet cannot import document numbers and dates without files. Upload the files first, then put each file name in the spreadsheet.
- Preview lists every problem by row. Nothing is saved until every row is valid. An import is all or nothing.
- A row that matches an existing vehicle registration refuses the whole import. An existing driver licence number does not.
- An import can be undone while unused. It is used after a later edit, a job, a trip, a renewed document, or any later change. Undo cancels the imported records with a reason.

## Backups

- A daily backup runs at 02:00 Asia/Colombo.
- A backup includes the database and the uploaded files.
- Backups are kept for 30 days.
- Backups are encrypted. The encryption key is kept in `.env` for now.
- A backup goes to a separate R2 account that the app cannot delete from. Until deploy is enabled, backups may stay on the local disk.
- A system administrator may restore a backup. A system administrator is an administrator or a super admin.
- A restore test may run on this Mac or in CI. The result is logged. The live R2 backup waits until deploy is enabled.

## Reports

- A senior manager and a transport manager may read every report figure. A clerk, a super admin and an administrator may not.
- The reports are fleet summary, vehicle, group, driver, expense, fuel use, renewals due and vehicle use.
- Unusual fuel use is any drop in km per litre against that vehicle's earlier full-tank fills.
- Renewals due are current documents at 30, 14 and 7 days.
- A used day is a day with a trip or a job. An idle day has neither. Under repair is counted from the repair start date to the close date.
- A period is any from-date and to-date in Asia/Colombo. The previous period is the same number of days immediately before that from-date.
- Reports may be filtered by vehicle, group, driver and period. A driver filter applies to trip figures. Fuel and expense figures use the vehicle, group and period, because a fill and an expense are not tied to a driver.
- Fleet summary, vehicle and group reports show trip count, kilometres, fuel litres, fuel fill cost, fuel expense amount, fuel price per litre, expense total with invoice, expense total without invoice, the difference, and the same figures for the previous period.
- A driver report shows trip count and kilometres for each driver, and each driver's fines and incidents.
- An expense report shows expense totals by category, with invoice, without invoice, and the difference.
- Fuel fill cost and the linked expense amount are shown separately. A report total counts the fuel cost once, from the linked expense, never from the fill as well.
- Fuel price per litre is the fill cost divided by the litres for the fills in that period, in whole cents, rounded half up. When there are no litres, the price is empty.
- Main totals use reviewed expenses and records that are not cancelled. Cancelled trips, fuel fills, expenses and invoices, and unreviewed expenses, stay out of the main totals and are shown separately.
- An expense is unreviewed until the first review is done and, when the second review step was on, until the second review is done.
- Missing invoices are shown separately. Reports also show the expense total with invoice, the expense total without invoice, and the difference.
- A total equals the sum of the entries behind it.
- A senior manager and a transport manager may read and export every report, including fuel use, renewals due and vehicle use. A clerk, a super admin and an administrator may not.
- A senior manager and a transport manager may export every report to Excel and PDF. A clerk, a super admin and an administrator may not.
- An export includes the report figures and the entries and invoices behind each total.
- The person exporting chooses whether to include charts.
- Every export runs in the background.
- When an export is ready, the person can download it on the Reports screen and also receives an email.
- Every export is kept for 30 days.

## Vehicles

- Ownership is stored as entered. Hire dates, hire rates and donor details are not recorded.
- When a vehicle leaves the fleet, it is cancelled with a reason and never deleted. A cancelled vehicle cannot be edited.

## Records

- Cancelled with a reason, never deleted. Who, when, old value and new value are always kept.
