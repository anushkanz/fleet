# Operations

Health, queues and the scheduler.

| Route | Who | Purpose |
| --- | --- | --- |
| `GET /api/v1/health` | Anyone who can reach the API (only the server itself) | 200 when PostgreSQL, Redis and the scheduler heartbeat answer, otherwise 503. Names the failed part, never the reason |
| `GET /api/v1/failed-jobs` | `users.manage` | List failed queue jobs |
| `POST /api/v1/failed-jobs/{id}/retry` | `users.manage` | Put a failed job back on the queue |

- Horizon runs the Redis queues. The Horizon dashboard stays closed; administrators use the failed job routes.
- `php artisan horizon` is the worker. `php artisan schedule:work` runs the scheduler.
- `php artisan fleet:scheduler-heartbeat` records that the scheduler is running. The schedule calls it every minute. A heartbeat older than three minutes fails the health check.
- The schedule also calls `php artisan fleet:send-daily-email` every minute. That command sends the daily reminders email at the set Asia/Colombo time.
- The schedule calls `php artisan fleet:backup` at 02:00 Asia/Colombo. Backups are described in [backups.md](backups.md).
- A super admin and an administrator can list and retry failed jobs. Other roles cannot.
- Used by the deploy and the uptime check. The reason for a failure is in the log.
