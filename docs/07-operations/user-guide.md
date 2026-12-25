# User guide

Staff work in the staff app. Each screen has a ? button that opens its help article. Help can also be searched from the Help screen. The menu groups the screens your role may open. On a desktop you can collapse it to icons. On a phone, use Menu. Open the account menu at the top right for Account settings and Sign out. After sign-in, choose English, Sinhala or Tamil on Account settings. The default is English. Any signed-in user can review and change the Sinhala and Tamil text on Translations. Search and page through the list to reach every key.

There is no sign-up page. An administrator creates accounts. There is no Drivers screen. A transport manager keeps driver records through the API or Import.

## Sign in

| Screen | Who |
| --- | --- |
| Sign in, forgot password, set password | Anyone with a staff account |
| Two-step login | Required for a super admin, an administrator and a senior manager. Optional for a clerk and a transport manager |

## Screens by role

| Screen | Super admin | Administrator | Transport manager | Clerk | Senior manager |
| --- | --- | --- | --- | --- | --- |
| Home | yes | yes | yes | yes | starts on Reports |
| Users, Lists, Settings | yes | yes | | | |
| Vehicles, Import, Jobs, Documents | | | yes | | |
| Trips, Fuel, Repairs, Services, Tyres, Incidents, Expenses | | | yes | yes | |
| Invoices | | | | yes | yes, view |
| Months | | | close and reopen | | view |
| Reports | | | view and export | | view and export |
| History | | | | | yes |
| Translations | yes | yes | yes | yes | yes |
| Help | yes | yes | yes | yes | yes |
| Account | yes | yes | yes | yes | yes |

The Documents and History menu items open a page that says the screen is being built. Vehicle documents are on the vehicle page. The change history is kept for every business change.

## Daily work

- A clerk and a transport manager enter trips, fuel, repairs, services, tyres and batteries, incidents, invoices and expenses.
- A transport manager assigns jobs, marks a driver on leave or not working, reviews trips and expenses, and closes a month after every expense in that month is reviewed.
- A senior manager reads reports, including fuel use, renewals due and vehicle use, opens invoices from a total, sees later changes on Months, and exports Excel or PDF.
- A super admin and an administrator manage users, lists and settings. They do not change trips or expenses.

Money is whole cents in LKR. Mileage is whole km. Business dates are Asia/Colombo. Records are cancelled with a reason and never deleted.

Pilot steps are in [go-live.md](go-live.md).
