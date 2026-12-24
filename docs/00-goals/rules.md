# Business rules

Agreed with the owner. If a task needs a rule that is not here, label the issue `needs-decision` and ask.

## People

| Role | Can | Cannot |
| --- | --- | --- |
| Super admin | Everything an administrator can, and manage administrators | Change trips or expenses |
| Administrator | Users, permissions, lists, settings | Change trips or expenses |
| Transport manager | Vehicles, drivers, jobs, trips, fuel, repairs, documents, expenses; review expenses; close months | Change the history |
| Clerk | Enter trips, fuel, expenses and invoices; correct them until reviewed | Assign jobs, change vehicles, review expenses |
| Senior manager | View and export reports, open invoices, see the history | Change records |

- Drivers are profiles only. They have no login. There are no driver screens.
- A driver licence is expiring from 30 days before the expiry date, through the expiry date. Dates are Asia/Colombo.
- A driver licence is valid through its expiry date. It is expired only after that date. Vehicle documents follow the same rule.
- This 30-day window is fixed. It is not the reminder days in Settings.
- Accounts are created inside the system. There is no sign-up page and no Google sign-in.
- The first super admin is created from the command line.

## Trips

- End mileage is never lower than start mileage.
- Start mileage should equal the vehicle's last end mileage. If not, a reason is required.
- A trip can exist without a job. Private use is marked.

## Assignment

- A vehicle that is under repair, already booked, or has expired insurance or revenue licence cannot be assigned.
- A vehicle with no current insurance or revenue licence can be assigned. The transport manager sees a warning and must confirm. The same person confirms. There is no second approver.
- A disposed vehicle, a cancelled vehicle, or a cancelled driver can be assigned. The transport manager sees a warning and must confirm.
- A driver licence that is expired cannot be assigned. A driver who is already booked cannot be assigned.
- If one job ends at the same time another starts, that is not a double-booking.
- Planned start and end are dates with times. Times are stored in UTC. Business time is Asia/Colombo.
- One office, one project. The transport manager assigns directly. Warning confirmation is not a second approval step.

## Money

- Every expense needs an invoice. Without one the payment still goes through, but it shows as **Invoice missing** and the transport manager is reminded every day until it is added.
- One invoice can cover several lines and vehicles. Lines add up to the total.
- Same supplier, invoice number and amount: warn.
- Fuel is paid by card, coupon or cash. A coupon's cost counts when it is used.
- The transport manager reviews expenses now. Reviewing is a separate permission, so a higher manager can take it over or be a second step later.
- After a month is closed, a change needs a reason and is shown to senior managers.

## Import

- Templates are one each for vehicles, drivers and documents. Each template is available as CSV and Excel.
- A spreadsheet cannot import document numbers and dates without files. Upload the files first, then put each file name in the spreadsheet.
- Preview lists every problem by row. Nothing is saved until every row is valid. An import is all or nothing.
- A row that matches an existing vehicle registration refuses the whole import. An existing driver licence number does not.
- An import can be undone while unused. It is used after a later edit, a job, a trip, a renewed document, or any later change. Undo cancels the imported records with a reason.

## Records

- Cancelled with a reason, never deleted. Who, when, old value and new value are always kept.
