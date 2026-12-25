# Repairs

Repair records and garage bills.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/repairs` | `repairs.manage` or `repairs.enter` | List repairs, including cancelled ones |
| `GET` | `/api/v1/repairs/{id}` | Those permissions | Open one repair |
| `POST` | `/api/v1/repairs` | Those permissions | Open a repair. The vehicle becomes under repair |
| `PATCH` | `/api/v1/repairs/{id}` | Those permissions | Correct an open repair |
| `POST` | `/api/v1/repairs/{id}/close` | Those permissions | Close with an end date. The vehicle becomes available |
| `POST` | `/api/v1/repairs/{id}/cancel` | Those permissions | Cancel with a reason. There is no delete route |

- Fields: vehicle, garage, start date, work done and parts. A closed repair also has an end date.
- Dates are calendar dates in Asia/Colombo.
- A vehicle may have only one open repair.
- A garage bill is an invoice with `repair` set to the open repair. Its lines use the repair vehicle. The invoice lines are the linked expenses.
- A clerk and a transport manager can read garages.
- A senior manager, a super admin and an administrator cannot use these routes.
- Cancelled with a reason, never deleted. Every change is kept in the history.
- The staff app `/repairs` screen lists repairs and opens one. `/repairs/{id}` shows the repair, lets a clerk or transport manager add a garage bill, close the repair, or cancel it.
