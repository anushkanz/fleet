# Vehicles

Vehicle records and the staff screens.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/vehicles` | `vehicles.manage`, `trips.manage` or `trips.enter` | List vehicles, including cancelled ones |
| `GET` | `/api/v1/vehicles/{id}` | `vehicles.manage`, `trips.manage` or `trips.enter` | Open one vehicle |
| `POST` | `/api/v1/vehicles` | `vehicles.manage` | Create a vehicle |
| `PATCH` | `/api/v1/vehicles/{id}` | `vehicles.manage` | Edit a vehicle that is not cancelled |
| `POST` | `/api/v1/vehicles/{id}/cancel` | `vehicles.manage` | Cancel with a reason. There is no delete route |
| `GET` | `/api/v1/vehicles/{id}/documents` | `documents.manage` | List current and previous documents |
| `POST` | `/api/v1/vehicles/{id}/documents` | `documents.manage` | Add the first current document of a type |
| `POST` | `/api/v1/vehicles/{id}/documents/{document}/renew` | `documents.manage` | Renew a current document and keep the old one |

- Fields: registration number, type, group, fuel type, ownership, status, tank size, current mileage, and an optional weekly fuel quota.
- Type, group and fuel type are active items from the lists. A vehicle may keep a list item that was switched off later.
- Ownership is stored as entered. Hire dates, hire rates and donor details are not recorded.
- When a vehicle leaves the fleet, it is cancelled with a reason. The vehicle stays in the list and cannot be edited.
- Tank size is whole litres. Mileage is whole km. A weekly fuel quota is optional and may have up to two decimal places. Only a transport manager can set it.
- After a trip is saved, corrected or cancelled, current mileage becomes the end mileage of the vehicle's latest remaining trip.
- Registration numbers are unique, ignoring spaces, hyphens and case. The number as entered is kept for display.
- Status is `available`, `in_use`, `under_repair` or `disposed`. A new vehicle starts as available.
- Cancelled with a reason, never deleted. A cancelled vehicle cannot be edited.
- Only a transport manager can change vehicles. A clerk can read vehicles for trip entry and cannot change them.
- Every change is kept in the history.
- Documents: registration, insurance, revenue licence and emission test. Each has a number, start date, expiry date and file.
- Renewing keeps the old document as history. There is one current document of each type.
- An unused document import can be undone. The document is cancelled with a reason and kept as history.
- The API marks a current document as expired, expiring in 7 days, expiring in 14 days, expiring in 30 days, or ok. Dates are Asia/Colombo.
- The staff app lists vehicles with search and filters for status, type and group. The vehicle page has Details and Documents tabs. The Details tab also lists that vehicle's fuel fills and km per litre, and that vehicle's incidents.
- A transport manager can read vehicle types, groups and fuel types so the screens can offer those lists.
