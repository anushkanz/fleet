# Jobs

Job records, assignment rules and the staff screens.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/jobs` | `jobs.manage`, `trips.manage` or `trips.enter` | List jobs, including cancelled ones |
| `GET` | `/api/v1/jobs/{id}` | `jobs.manage`, `trips.manage` or `trips.enter` | Open one job |
| `POST` | `/api/v1/jobs` | `jobs.manage` | Create a job |
| `PATCH` | `/api/v1/jobs/{id}` | `jobs.manage` | Edit a job that is not cancelled |
| `POST` | `/api/v1/jobs/{id}/cancel` | `jobs.manage` | Cancel with a reason. There is no delete route |

- Fields: purpose, destination, planned start, planned end, vehicle and driver.
- Planned start and end are dates with times. Times are stored in UTC. Business time is Asia/Colombo. The planned end must be after the planned start.
- Public ids are ULIDs.
- Only a transport manager can assign jobs. A clerk can read jobs for trip entry and cannot change them.
- Cancelled with a reason, never deleted. A cancelled job cannot be edited.
- Every change is kept in the history.
- A vehicle that is under repair, already booked, past the service grace period, or has expired insurance or a revenue licence cannot be assigned.
- A driver who is already booked, whose licence is expired, or who is marked on leave or not working, cannot be assigned. A licence is valid through its expiry date.
- The Jobs screen lists each open driver so a transport manager can mark leave or not working, or mark the driver working again.
- If one job ends at the same time another starts, that is not a double-booking.
- Overlap is also a database exclusion constraint, so two people cannot double-book a vehicle or a driver.
- A vehicle with no current insurance or revenue licence, a disposed vehicle, a cancelled vehicle, or a cancelled driver can be assigned after the transport manager confirms the warning. The same person confirms. There is no second approver.
- Missing warning confirmation returns `409` with the warning list. Send `confirm_warnings` to continue.
- The staff app shows a calendar by vehicle and by driver. The assign form lists why a vehicle or driver is blocked or needs a warning. Assign, change and cancel go through the API.
