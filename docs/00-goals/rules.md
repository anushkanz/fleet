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

- Drivers are profiles only. They have no login.
- Accounts are created inside the system. There is no sign-up page and no Google sign-in.
- The first super admin is created from the command line.

## Trips

- End mileage is never lower than start mileage.
- Start mileage should equal the vehicle's last end mileage. If not, a reason is required.
- A trip can exist without a job. Private use is marked.

## Assignment

- A vehicle that is under repair, already booked, or has expired insurance or revenue licence cannot be assigned.
- One office, one project. The transport manager assigns directly; there is no approval step.

## Money

- Every expense needs an invoice. Without one the payment still goes through, but it shows as **Invoice missing** and the transport manager is reminded every day until it is added.
- One invoice can cover several lines and vehicles. Lines add up to the total.
- Same supplier, invoice number and amount: warn.
- Fuel is paid by card, coupon or cash. A coupon's cost counts when it is used.
- The transport manager reviews expenses now. Reviewing is a separate permission, so a higher manager can take it over or be a second step later.
- After a month is closed, a change needs a reason and is shown to senior managers.

## Records

- Cancelled with a reason, never deleted. Who, when, old value and new value are always kept.
