# Trips

Trip records and mileage rules. The paper book screens come in a later issue.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/trips` | `trips.manage` or `trips.enter` | List trips, including cancelled ones |
| `GET` | `/api/v1/trips/{id}` | `trips.manage` or `trips.enter` | Open one trip |
| `POST` | `/api/v1/trips` | `trips.manage` or `trips.enter` | Save one trip. Send an `Idempotency-Key` header |
| `PATCH` | `/api/v1/trips/{id}` | `trips.manage` or `trips.enter` | Correct a trip that is not cancelled |
| `POST` | `/api/v1/trips/{id}/cancel` | `trips.manage` or `trips.enter` | Cancel with a reason. There is no delete route |

- Fields: date, vehicle, driver, start mileage, end mileage, details, official or private, and an optional job.
- The date is a calendar date in Asia/Colombo. Mileage is whole km. Public ids are ULIDs.
- End mileage cannot be lower than start mileage. The database keeps the same rule.
- The last end mileage is the end mileage of the vehicle's previous trip, in date then id order. The first trip on a vehicle may start at any whole km, with no mismatch reason.
- If start mileage differs from the last end mileage, a reason is required: `missing_page`, `replaced_meter` or `other`.
- Correcting or cancelling a trip rechecks the remaining trips on that vehicle.
- After a trip is saved, corrected or cancelled, the vehicle current mileage becomes the end mileage of the vehicle's latest remaining trip.
- A job on a trip does not have to use the same vehicle and driver.
- This API saves one trip at a time. The same `Idempotency-Key` for the same user returns the first saved trip. The same key with a different body is refused.
- A clerk and a transport manager can list, create and correct trips. A super admin, an administrator and a senior manager cannot.
- Cancelled with a reason, never deleted. A cancelled trip cannot be edited.
- Every change is kept in the history.
- There is no trips screen in this issue.
