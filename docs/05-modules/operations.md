# Operations

| Route | Who | Purpose |
| --- | --- | --- |
| `GET /api/v1/health` | Anyone who can reach the API (only the server itself) | 200 when PostgreSQL and Redis answer, otherwise 503. Names the failed part, never the reason |

Used by the deploy and the uptime check. The reason for a failure is in the log.
