# Drivers

Driver profiles. Drivers have no login. There are no driver screens. The staff app uses driver records on the job screens.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/drivers` | `drivers.manage`, `trips.manage` or `trips.enter` | List drivers, including cancelled ones |
| `GET` | `/api/v1/drivers/{id}` | `drivers.manage`, `trips.manage` or `trips.enter` | Open one driver |
| `POST` | `/api/v1/drivers` | `drivers.manage` | Create a driver |
| `PATCH` | `/api/v1/drivers/{id}` | `drivers.manage` | Edit a driver that is not cancelled |
| `POST` | `/api/v1/drivers/{id}/cancel` | `drivers.manage` | Cancel with a reason. There is no delete route |

- Fields: name, contact details, licence number, licence classes and licence expiry.
- Contact details and licence classes are stored as entered. There is no separate login, email or password.
- Licence expiry is a business date in Asia/Colombo. A licence is valid through that date and expired only after it.
- Personal details are visible only with `drivers.manage`. A clerk can read a driver id, name and cancelled flag for trip entry. Every other role is refused.
- Only a transport manager can change drivers.
- Cancelled with a reason, never deleted. A cancelled driver cannot be edited.
- Every change is kept in the history.
- There is no Drivers menu, list, profile, create or edit screen.
- Drivers can be imported from a spreadsheet on the Import screen. Licence numbers are not unique.
