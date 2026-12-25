# History

Every business change is kept: who, when, old value, new value, reason and request ID.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/history` | `history.view` | Read history. Filter by `record_type`, `record_id`, `user` (actor ULID) and `date` (Asia/Colombo) |

- There is no route to edit or delete history.
- Dates in the filter are calendar days in Asia/Colombo.
- User create, edit, deactivate, reactivate, invitation resend, two-step reset and super admin creation are recorded now. List, settings, file uploads, vehicle records, vehicle documents, driver records, jobs, trips, fuel, expenses, invoices, repairs and month close are recorded too. Later modules write to the same history.
