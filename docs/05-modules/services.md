# Services

Service plans, service records, due dates and booking blocks.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/service-type-plans` | `services.manage` or `services.enter` | List default plans by vehicle type |
| `POST` | `/api/v1/service-type-plans` | Those permissions | Save a default plan and apply it to vehicles of that type |
| `GET` | `/api/v1/service-type-plans/{id}` | Those permissions | Open one default plan |
| `PATCH` | `/api/v1/service-type-plans/{id}` | Those permissions | Change a default plan that is not cancelled |
| `POST` | `/api/v1/service-type-plans/{id}/cancel` | Those permissions | Cancel with a reason. There is no delete route |
| `GET` | `/api/v1/service-plans` | Those permissions | List plans on vehicles |
| `POST` | `/api/v1/service-plans` | Those permissions | Save a plan on a vehicle |
| `GET` | `/api/v1/service-plans/{id}` | Those permissions | Open one vehicle plan |
| `PATCH` | `/api/v1/service-plans/{id}` | Those permissions | Change a vehicle plan that is not cancelled |
| `POST` | `/api/v1/service-plans/{id}/cancel` | Those permissions | Cancel with a reason. There is no delete route |
| `GET` | `/api/v1/service-records` | Those permissions | List service records |
| `POST` | `/api/v1/service-records` | Those permissions | Record a completed service |
| `GET` | `/api/v1/service-records/{id}` | Those permissions | Open one service record |
| `PATCH` | `/api/v1/service-records/{id}` | Those permissions | Correct a service record that is not cancelled |
| `POST` | `/api/v1/service-records/{id}/cancel` | Those permissions | Cancel with a reason. There is no delete route |

- A default plan has a vehicle type, a name, an interval in whole km and an interval in months.
- A vehicle plan has a name, interval km, interval months, last service date and last service mileage.
- A vehicle may have more than one plan.
- A new vehicle receives the current default plans for its type. Counting starts from the create date and the vehicle current mileage until a service is recorded.
- A completed service is a service record: plan, date, mileage and work done. Dates are Asia/Colombo. Mileage is whole km.
- Due is when mileage or date comes first.
- A warning starts 7 days or 1000 km ahead, whichever comes first.
- The grace period is 7 days or 1000 km after due, whichever comes first. After the grace period the vehicle cannot be booked.
- Due, warning and overdue services appear on Home, `GET /api/v1/reminders` and the daily email.
- A clerk and a transport manager can set a plan and record a service. A clerk can read vehicle types so the Services screen can offer them.
- Cancelled with a reason, never deleted. Every change is kept in the history.
- The staff app `/services` screen sets defaults and vehicle plans and records a service. `/services/{id}` opens a service record and can cancel it.
