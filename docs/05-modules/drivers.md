# Drivers

Driver profiles. Drivers have no login. There are no driver screens. The staff app uses driver records on the job screens.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/drivers` | `drivers.manage`, `trips.manage` or `trips.enter` | List drivers, including cancelled ones |
| `GET` | `/api/v1/drivers/{id}` | `drivers.manage`, `trips.manage` or `trips.enter` | Open one driver |
| `POST` | `/api/v1/drivers` | `drivers.manage` | Create a driver |
| `PATCH` | `/api/v1/drivers/{id}` | `drivers.manage` | Edit a driver that is not cancelled |
| `POST` | `/api/v1/drivers/{id}/cancel` | `drivers.manage` | Cancel with a reason. There is no delete route |
| `POST` | `/api/v1/drivers/{id}/not-working` | `drivers.manage` | Mark the driver on leave or not working |
| `POST` | `/api/v1/drivers/{id}/working` | `drivers.manage` | Mark the driver working again |

- Fields: name, contact details, licence number, licence classes and licence expiry.
- Contact details and licence classes are stored as entered. There is no separate login, email or password.
- Licence expiry is a business date in Asia/Colombo. A licence is valid through that date and expired only after it.
- Personal details are visible only with `drivers.manage`. A clerk can read a driver id, name, cancelled flag and whether the driver is on leave or not working. Every other role is refused.
- Only a transport manager can change drivers, including marking leave or not working.
- For now leave is a flag, not a date range. Overtime and allowances are not recorded here.
- A driver on leave or not working cannot be assigned to a job. Marking working again allows assignment.
- A cancelled driver cannot be marked on leave or working.
- Cancelled with a reason, never deleted. A cancelled driver cannot be edited.
- Every change is kept in the history.
- There is no Drivers menu, list, profile, create or edit screen.
- Drivers can be imported from a spreadsheet on the Import screen. Licence numbers are not unique.

## Driver data export and removal

Driver profiles hold a name, contact details, licence number, licence classes and licence expiry. Drivers have no login. There is no staff Drivers screen.

**Who can see the data**

- A transport manager, with `drivers.manage`, can list and open every driver, including contact details and licence fields.
- A clerk can list and open a driver id, name, cancelled flag and whether the driver is on leave or not working. Contact details and licence fields stay hidden.
- A super admin, an administrator and a senior manager cannot list or open drivers.
- A driver report and a report export show trip count and kilometres for each driver. They do not include contact details or licence fields.

**Export steps**

1. Sign in as a transport manager.
2. Read `GET /api/v1/drivers` for every profile, or `GET /api/v1/drivers/{id}` for one profile.
3. To load many profiles at once, use the driver spreadsheet template on Import, then keep the filled file off the repository.
4. A senior manager or a transport manager can export the driver report. That file has trip figures, not personal contact or licence details.

**Removal steps**

1. Sign in as a transport manager.
2. Cancel the driver with a reason: `POST /api/v1/drivers/{id}/cancel`.
3. The driver stays in the database. Contact details and licence fields stay on the cancelled record.
4. Records are cancelled with a reason and never deleted. The change history keeps who, when, the old value and the new value.
5. There is no delete route. `DELETE /api/v1/drivers/{id}` returns 405.
