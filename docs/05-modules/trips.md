# Trips

Trip records, mileage rules and the paper book screens.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/trips` | `trips.manage` or `trips.enter` | List trips, including cancelled ones |
| `GET` | `/api/v1/trips/print` | `trips.manage` or `trips.enter` | PDF for one vehicle and a date range |
| `GET` | `/api/v1/trips/{id}` | `trips.manage` or `trips.enter` | Open one trip |
| `POST` | `/api/v1/trips` | `trips.manage` or `trips.enter` | Save one trip. Send an `Idempotency-Key` header |
| `PATCH` | `/api/v1/trips/{id}` | `trips.manage` or `trips.enter` | Correct a trip that is not cancelled. A clerk cannot correct a reviewed trip |
| `POST` | `/api/v1/trips/{id}/cancel` | `trips.manage` or `trips.enter` | Cancel with a reason. A clerk cannot cancel a reviewed trip. There is no delete route |
| `POST` | `/api/v1/trips/{id}/review` | `trips.manage` | Mark a trip reviewed |

- Fields: date, vehicle, driver, start mileage, end mileage, details, official or private, an optional job, and an optional photo.
- The date is a calendar date in Asia/Colombo. Mileage is whole km. Public ids are ULIDs.
- End mileage cannot be lower than start mileage. The database keeps the same rule.
- The last end mileage is the end mileage of the vehicle's previous trip, in date then id order. If the vehicle has no remaining trip, the first start must equal the vehicle current mileage, or a mismatch reason is required.
- If start mileage differs from the last end mileage, a reason is required: `missing_page`, `replaced_meter` or `other`.
- Correcting or cancelling a trip rechecks the remaining trips on that vehicle.
- After a trip is saved, corrected or cancelled, the vehicle current mileage becomes the end mileage of the vehicle's latest remaining trip.
- A job on a trip does not have to use the same vehicle and driver.
- A photo of the paper page is stored as evidence on each trip saved from that page.
- A saved trip needs review until a transport manager reviews it.
- After a month is closed, only the transport manager may create, correct or cancel a trip dated in that month, and a reason is required.
- This API saves one trip at a time. The same `Idempotency-Key` for the same user returns the first saved trip. The same key with a different body is refused.
- A clerk and a transport manager can list, create and correct trips. A clerk can read vehicles, driver names and jobs, and cannot change them. Driver contact and licence details stay hidden from a clerk.
- A super admin, an administrator and a senior manager cannot change trips.
- Cancelled with a reason, never deleted. A cancelled trip cannot be edited.
- Every change is kept in the history.
- The staff app `/trips` screen is paper book entry: choose a vehicle, enter one line per trip, keep problem lines marked, and attach the page photo. A line may include litres, cost, fuel mileage, method, full tank, card last four and coupon number or code. When litres and cost are both filled, Save line also saves a standalone fuel fill. If they are empty, or only one is filled, only the trip is saved. Unsaved lines stay in the browser for that user until saved or sign-out. The line fields appear after those drafts are loaded. A dropped save is sent again once with the same `Idempotency-Key`. `/trips/{id}` shows the trip and lets a transport manager review it.
- A clerk and a transport manager can print a PDF for one vehicle and a date range. The PDF shows the registration and dates, the trip lines with every paper book column, then the fuel fills for that vehicle and range. Trip litres and cost cells stay empty because a fill is not tied to a trip. Cancelled trips and fills are marked.
