# Incidents

Accidents, claims and fines.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/incidents` | `incidents.manage` or `incidents.enter` | List incidents, including cancelled ones. Optional `vehicle` filters by vehicle |
| `POST` | `/api/v1/incidents` | Those permissions | Record an incident |
| `GET` | `/api/v1/incidents/{id}` | Those permissions | Open one incident |
| `PATCH` | `/api/v1/incidents/{id}` | Those permissions | Correct an incident that is not cancelled |
| `POST` | `/api/v1/incidents/{id}/cancel` | Those permissions | Cancel with a reason. A linked fine expense is cancelled too. There is no delete route |
| `POST` | `/api/v1/incidents/{id}/fine/pay` | Those permissions | Mark an open fine, or a fine that needs a court appearance, as paid |
| `POST` | `/api/v1/incidents/{id}/fine/court` | Those permissions | Move an open fine to court appearance needed |
| `POST` | `/api/v1/incidents/{id}/fine/close` | Those permissions | Close a court fine without payment. Details are required |
| `POST` | `/api/v1/incidents/{id}/claim/claimed` | Those permissions | Move an open claim to claimed |
| `POST` | `/api/v1/incidents/{id}/claim/paid` | Those permissions | Move a claimed claim to got paid |
| `POST` | `/api/v1/incidents/{id}/claim/refuse` | Those permissions | Refuse a claim after it is claimed |

- An incident records the date, vehicle, driver, place, description, police station details and files.
- An incident can have only a fine, only a claim, both, or neither.
- A fine starts as Open. It needs a photo, a fine amount in whole cents, and who issued it: police, Court, or another party.
- If the fine is issued by police, the expense supplier is Police. If it is issued by Court, the supplier is Court. Another party uses a chosen supplier or a new supplier name.
- A fine creates one expense with amount 0, category Fine, Invoice missing. When the fine is paid, the expense is updated to the fine amount. When the fine is closed without payment, the expense stays at the current payment value.
- A claim starts as Open, then claimed, then got paid. A claim can be refused only after it is claimed.
- Incident dates are calendar dates in Asia/Colombo.
- After a month is closed, only the transport manager may create or change an incident dated in that month, and a reason is required.
- A senior manager, a super admin and an administrator cannot use these routes. A senior manager and a transport manager see each driver's fines and incidents on the driver report.
- Cancelled with a reason, never deleted. Every change is kept in the history.
- The staff app `/incidents` screen records an incident. `/incidents/{id}` changes fine and claim status or cancels the incident. The vehicle page lists that vehicle's incidents.
