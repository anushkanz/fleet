# Months

Month close for trips, fuel, invoices and expenses.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/months` | `months.close` or `history.view` | List months that have been closed, including ones later reopened |
| `POST` | `/api/v1/months/close` | `months.close` | Close a calendar month. Body: `year`, `month` |
| `POST` | `/api/v1/months/{id}/reopen` | `months.close` | Reopen a closed month |
| `GET` | `/api/v1/month-changes` | `months.close` or `history.view` | List later changes made after a close |

- A month is a calendar month in Asia/Colombo, from the first day to the last day.
- A close covers expenses, invoices, trips and fuel dated in that month.
- Every expense in that month must be reviewed before close. Cancelled expenses are left out. When the second review step was on, that second review must also be done.
- After close, only the transport manager may create, correct or cancel a covered record dated in that month, and a reason is required.
- A new record dated in a closed month can still be saved by the transport manager, with a reason.
- The transport manager can reopen a closed month. After reopen, a clerk can enter records again.
- Later changes are listed for senior managers.
- A clerk, a super admin and an administrator cannot close a month or read the month list.
- Every close, reopen and later change is kept in the history.
- The staff app `/months` screen lets a transport manager close and reopen a month. A senior manager can open the same screen to see closed months and later changes.
