# Lists and settings

Editable lists and the settings the later modules use.

| List | Path |
| --- | --- |
| Vehicle types | `/api/v1/lists/vehicle-types` |
| Vehicle groups | `/api/v1/lists/vehicle-groups` |
| Fuel types | `/api/v1/lists/fuel-types` |
| Expense categories | `/api/v1/lists/expense-categories` |
| Suppliers | `/api/v1/lists/suppliers` |
| Garages | `/api/v1/lists/garages` |

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/lists/{list}` | `lists.manage`, `vehicles.manage` for vehicle types, groups and fuel types, a clerk or transport manager for expense categories and suppliers, or a clerk or transport manager for garages | List items, including switched-off ones |
| `POST` | `/api/v1/lists/{list}` | `lists.manage` | Add an item |
| `PATCH` | `/api/v1/lists/{list}/{id}` | `lists.manage` | Rename an item |
| `POST` | `/api/v1/lists/{list}/{id}/switch-off` | `lists.manage` | Switch an item off. There is no delete route |
| `POST` | `/api/v1/lists/{list}/{id}/switch-on` | `lists.manage` | Switch an item on again |
| `GET` | `/api/v1/settings` | `settings.manage` | Read reminder days, daily email time and the second review step |
| `PUT` | `/api/v1/settings` | `settings.manage` | Save those settings |

- Used list items are switched off, not deleted.
- Settings start empty until an administrator saves them. The second review step starts off. When it is turned on, it applies to expenses saved after that change.
- Daily email time is Asia/Colombo. The daily reminders email uses that time. Reminder days in Settings are stored for later use and are not used by that email.
- Every change is kept in the history.
