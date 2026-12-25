# Reports

Report figures, screens and exports for a senior manager and a transport manager.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/reports/lookups` | `reports.view` | Vehicles, groups and drivers for the report filters |
| `GET` | `/api/v1/reports/fleet` | `reports.view` | Fleet summary for a period, compared with the previous period |
| `GET` | `/api/v1/reports/vehicles` | `reports.view` | The same figures for each vehicle |
| `GET` | `/api/v1/reports/vehicles/{id}` | `reports.view` | The same figures for one vehicle |
| `GET` | `/api/v1/reports/groups` | `reports.view` | The same figures for each vehicle group |
| `GET` | `/api/v1/reports/drivers` | `reports.view` | Trip count and kilometres for each driver, with that driver's fines and incidents |
| `GET` | `/api/v1/reports/expenses` | `reports.view` | Expense totals by category |
| `GET` | `/api/v1/reports/fuel` | `reports.view` | Unusual fuel use in the period |
| `GET` | `/api/v1/reports/renewals` | `reports.view` | Current documents due in 30, 14 or 7 days |
| `GET` | `/api/v1/reports/use` | `reports.view` | Used, idle and under-repair days |
| `POST` | `/api/v1/reports/exports` | `reports.export` | Queue an Excel or PDF export. The file is written in the background |
| `GET` | `/api/v1/reports/exports` | `reports.export` | List this person's exports |
| `GET` | `/api/v1/reports/exports/{id}` | `reports.export` | Read one of this person's exports |
| `GET` | `/api/v1/reports/exports/{id}/file` | `reports.export` | Download a ready export |

- Query: `from` and `to` are required Asia/Colombo dates. Optional filters: `vehicle`, `group`, `driver`.
- The previous period is the same number of days immediately before `from`.
- A driver filter applies to trip figures. Fuel and expense figures use the vehicle, group and period.
- Fleet, vehicle and group figures: trip count, kilometres, fuel litres, fill cost, linked fuel expense amount, price per litre, expense total with invoice, expense total without invoice, the difference, and the expense total.
- Fuel fill cost and the linked expense amount are shown separately. The expense total counts the fuel cost once, from the linked expense.
- Price per litre is the fill cost divided by litres, in whole cents, rounded half up. It is empty when there are no litres.
- Main totals use reviewed expenses and records that are not cancelled. Cancelled trips, fills and expenses, and unreviewed expenses, are listed separately.
- Missing invoices are listed separately. Each report also returns the entries behind its totals.
- Unusual fuel use is a fill in the period whose km per litre is lower than an earlier full-tank fill on that vehicle. Cancelled fills are listed separately. A driver filter does not apply.
- Renewals due lists current documents at 30, 14 and 7 days as of today in Asia/Colombo. The from and to dates are still required.
- A used day has a trip or a job. An idle day has neither. Under repair is counted from the repair start date to the close date. An open repair counts through today. Cancelled trips, jobs and repairs are left out.
- A clerk, a super admin and an administrator cannot read these routes.

## Export

- A senior manager and a transport manager may export. A clerk, a super admin and an administrator may not.
- Body: `report` (`fleet`, `vehicles`, `vehicle`, `groups`, `drivers`, `expenses`, `fuel`, `renewals` or `use`), `format` (`xlsx` or `pdf`), `include_charts`, `from` and `to`. Optional filters: `vehicle`, `group`, `driver`. A vehicle report needs `vehicle`.
- Every export is queued. The API answers `202`.
- The file includes the report figures and the entries and invoices behind each total.
- When charts are included, the Excel file has a Charts sheet and the PDF draws the same comparisons.
- When the file is ready, the person can download it and receives an email with a link to Reports. The email uses that person's language.
- Each person lists and downloads only their own exports.
- `fleet:purge-report-exports` runs daily. After 30 days the file is removed and the export is marked expired.
- Starting an export is written in the change history.

## Screens

| Screen | Path | Who |
| --- | --- | --- |
| Fleet summary | `/reports` | Transport manager, senior manager |
| Vehicles | `/reports/vehicles` | Transport manager, senior manager |
| Vehicle | `/reports/vehicles/{id}` | Transport manager, senior manager |
| Groups | `/reports/groups` | Transport manager, senior manager |
| Drivers | `/reports/drivers` | Transport manager, senior manager |
| Expenses | `/reports/expenses` | Transport manager, senior manager |
| Fuel use | `/reports/fuel` | Transport manager, senior manager |
| Renewals | `/reports/renewals` | Transport manager, senior manager |
| Vehicle use | `/reports/use` | Transport manager, senior manager |

- Each report shows a graph, a table, and the previous period. Staff can view the graph as bars, columns or a pie. The chosen type stays in the address as `chart`. A pie uses this period only, and only rows that share a unit. Fuel use has no pie, because it has one unusual-fill count.
- A total opens the entries behind it. A senior manager can open an invoice from that list.
- A senior manager can view reports and cannot change records.
- Each report screen can start an Excel or PDF export, with or without charts, and lists that person's exports for download.
