# Reports

Report figures and screens for a senior manager and a transport manager.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/reports/lookups` | `reports.view` | Vehicles, groups and drivers for the report filters |
| `GET` | `/api/v1/reports/fleet` | `reports.view` | Fleet summary for a period, compared with the previous period |
| `GET` | `/api/v1/reports/vehicles` | `reports.view` | The same figures for each vehicle |
| `GET` | `/api/v1/reports/vehicles/{id}` | `reports.view` | The same figures for one vehicle |
| `GET` | `/api/v1/reports/groups` | `reports.view` | The same figures for each vehicle group |
| `GET` | `/api/v1/reports/drivers` | `reports.view` | Trip count and kilometres for each driver |
| `GET` | `/api/v1/reports/expenses` | `reports.view` | Expense totals by category |

- Query: `from` and `to` are required Asia/Colombo dates. Optional filters: `vehicle`, `group`, `driver`.
- The previous period is the same number of days immediately before `from`.
- A driver filter applies to trip figures. Fuel and expense figures use the vehicle, group and period.
- Fleet, vehicle and group figures: trip count, kilometres, fuel litres, fill cost, linked fuel expense amount, price per litre, expense total with invoice, expense total without invoice, the difference, and the expense total.
- Fuel fill cost and the linked expense amount are shown separately. The expense total counts the fuel cost once, from the linked expense.
- Price per litre is the fill cost divided by litres, in whole cents, rounded half up. It is empty when there are no litres.
- Main totals use reviewed expenses and records that are not cancelled. Cancelled trips, fills and expenses, and unreviewed expenses, are listed separately.
- Missing invoices are listed separately. Each report also returns the entries behind its totals.
- A clerk, a super admin and an administrator cannot read these routes.

## Screens

| Screen | Path | Who |
| --- | --- | --- |
| Fleet summary | `/reports` | Transport manager, senior manager |
| Vehicles | `/reports/vehicles` | Transport manager, senior manager |
| Vehicle | `/reports/vehicles/{id}` | Transport manager, senior manager |
| Groups | `/reports/groups` | Transport manager, senior manager |
| Drivers | `/reports/drivers` | Transport manager, senior manager |
| Expenses | `/reports/expenses` | Transport manager, senior manager |

- Each report shows a graph, a table, and the previous period.
- A total opens the entries behind it. A senior manager can open an invoice from that list.
- A senior manager can view reports and cannot change records.
- Excel and PDF export belong to the next issue.
