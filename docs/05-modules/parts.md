# Tyres and batteries

Fitted tyres and batteries, replacement history and end-of-life reminders.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/vehicle-parts` | `parts.manage` or `parts.enter` | List tyres and batteries |
| `POST` | `/api/v1/vehicle-parts` | Those permissions | Fit a tyre or battery |
| `GET` | `/api/v1/vehicle-parts/{id}` | Those permissions | Open one tyre or battery |
| `PATCH` | `/api/v1/vehicle-parts/{id}` | Those permissions | Correct a current tyre or battery |
| `POST` | `/api/v1/vehicle-parts/{id}/replace` | Those permissions | Fit a replacement and keep the old item as history |
| `POST` | `/api/v1/vehicle-parts/{id}/cancel` | Those permissions | Cancel with a reason. There is no delete route |

- A tyre or battery has a vehicle, kind, fitted date, fitted mileage, position, life in whole km and life in months.
- Position is stored as entered.
- Life ends when mileage or date comes first.
- A reminder appears 7 days or 1000 km before the end of life, whichever comes first. Items at the end of life stay in reminders.
- Near-end and end-of-life items appear on Home, `GET /api/v1/reminders` and the daily email.
- A clerk and a transport manager can fit and replace them.
- A replaced item is kept as history. Cancelled with a reason, never deleted. Every change is kept in the history.
- The staff app `/tyres` screen fits a tyre or battery. `/tyres/{id}` opens one item, replaces it or cancels it.
