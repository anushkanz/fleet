# Vehicles

Vehicle records and the staff screens.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/vehicles` | `vehicles.manage` | List vehicles, including cancelled ones |
| `GET` | `/api/v1/vehicles/{id}` | `vehicles.manage` | Open one vehicle |
| `POST` | `/api/v1/vehicles` | `vehicles.manage` | Create a vehicle |
| `PATCH` | `/api/v1/vehicles/{id}` | `vehicles.manage` | Edit a vehicle that is not cancelled |
| `POST` | `/api/v1/vehicles/{id}/cancel` | `vehicles.manage` | Cancel with a reason. There is no delete route |

- Fields: registration number, type, group, fuel type, ownership, status, tank size and current mileage.
- Type, group and fuel type are active items from the lists. A vehicle may keep a list item that was switched off later.
- Ownership is stored as entered. Hire dates and donor details come in a later issue.
- Tank size is whole litres. Mileage is whole km.
- Registration numbers are unique, ignoring spaces, hyphens and case. The number as entered is kept for display.
- Status is `available`, `in_use`, `under_repair` or `disposed`. A new vehicle starts as available.
- Cancelled with a reason, never deleted. A cancelled vehicle cannot be edited.
- Only a transport manager can change vehicles. A clerk cannot.
- Every change is kept in the history.
- The staff app lists vehicles with search and filters for status, type and group. The vehicle page has Details and Documents tabs. Documents is filled by a later issue.
- A transport manager can read vehicle types, groups and fuel types so the screens can offer those lists.
