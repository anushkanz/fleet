# Invoices and expenses

Invoice and expense records.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/invoices` | `invoices.enter`, `expenses.enter`, `expenses.manage` or `invoices.view` | List invoices, including cancelled ones. `same_person=1` keeps invoices with an expense entered and reviewed by the same person |
| `GET` | `/api/v1/invoices/{id}` | Those permissions | Open one invoice |
| `POST` | `/api/v1/invoices` | `invoices.enter`, `expenses.enter` or `expenses.manage` | Save an invoice with lines, or attach expenses that are missing an invoice. `repair` links a garage bill to an open repair |
| `PATCH` | `/api/v1/invoices/{id}` | Those write permissions | Correct an invoice that is not cancelled |
| `POST` | `/api/v1/invoices/{id}/cancel` | Those write permissions | Cancel with a reason. Linked expenses are cancelled too. There is no delete route |
| `GET` | `/api/v1/expenses` | `expenses.enter` or `expenses.manage` or `invoices.enter` | List expenses, including cancelled ones. `same_person=1` keeps expenses entered and reviewed by the same person |
| `GET` | `/api/v1/expenses/{id}` | Those permissions | Open one expense, with the invoice file when one is attached |
| `POST` | `/api/v1/expenses` | Those write permissions | Save one expense. Without an invoice it is Invoice missing |
| `PATCH` | `/api/v1/expenses/{id}` | Those write permissions | Correct an expense that is not cancelled |
| `POST` | `/api/v1/expenses/{id}/cancel` | Those write permissions | Cancel a standalone expense with a reason. There is no delete route |
| `POST` | `/api/v1/expenses/{id}/review` | `expenses.review` | Review one expense. When the second review step was on at create, a second call records the second review |

- Invoice fields: supplier, number, date, total in whole cents, and the uploaded file. Each line is a vehicle, expense category, description and amount. Lines add up to the total. The database also refuses a saved invoice whose lines do not add up.
- Expense fields: date, vehicle, category, description, amount in whole cents, supplier, and an optional invoice.
- Dates are calendar dates in Asia/Colombo.
- Same supplier, invoice number and amount: the invoice is saved and `warnings` includes `duplicate`.
- Review is on each expense. An expense that is still Invoice missing can be reviewed.
- A clerk can correct an expense until it is reviewed. A clerk can correct an invoice until any of its expenses is reviewed. A transport manager can still change it after review.
- After a month is closed, only the transport manager may create, correct or cancel an expense or invoice dated in that month, and a reason is required.
- When the second review step is on, it applies to new expenses only. The transport manager does both reviews. The same person may enter and review.
- A senior manager can open invoices and cannot change invoices or expenses. A super admin and an administrator cannot use these routes.
- A clerk and a transport manager can read expense categories and suppliers.
- Cancelled with a reason, never deleted. Every change is kept in the history.
- A fuel fill creates one linked expense. That expense is cancelled with the fill, and it follows fuel corrections until it is reviewed.
- A fine creates one linked expense with amount 0. Ordinary expenses still need an amount of at least 1. The fine expense is cancelled with the incident.
- The staff app `/expenses` screen lets a transport manager and a clerk enter an expense and attach a missing invoice. `/expenses/{id}` shows the expense with the invoice beside it and lets a transport manager review it. `/invoices` lets a clerk enter an invoice with split lines and a file. A senior manager can open invoices. Both lists can filter records entered and reviewed by the same person. Amounts are shown in LKR.
