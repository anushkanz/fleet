# Reminders

Daily email for missing invoices, documents and licences at 30, 14 and 7 days, and services in warning, due or overdue.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/reminders` | `documents.manage`, `services.manage` or `services.enter` | List current documents and driver licences at 30, 14 and 7 days, and services in warning, due or overdue. A clerk sees services only |

- `php artisan fleet:send-daily-email` is the daily check. The scheduler runs it every minute.
- The check uses Asia/Colombo. It sends only when the current time matches the daily email time in Settings.
- If the daily email time has not been saved, the check skips sending.
- Each active transport manager receives one email per day. Other roles do not.
- The daily email uses that transport manager's language.
- The email lists expenses that are still Invoice missing. Cancelled expenses are left out.
- Current vehicle documents and driver licences are listed when expiry is 30, 14 or 7 days away. Cancelled vehicles, cancelled documents and cancelled drivers are left out.
- The email does not use the reminder days in Settings.
- The send is a queued job with three tries. A job that still fails is listed on the failed job routes, and an administrator can retry it.
- Current service plans are listed when they are in warning, due or overdue. A warning starts 7 days or 1000 km ahead. After the 7 day or 1000 km grace period the service is overdue.
- The staff app Home screen reads these reminders. A transport manager sees documents, licences and services. A clerk sees services.
