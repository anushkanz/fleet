# Access

Roles, permissions and staff sign-in. Staff app sign-in screens are in [staff-app.md](staff-app.md).

| Role | Permissions |
| --- | --- |
| Super admin | Everything an administrator has, plus `administrators.manage` |
| Administrator | `users.manage`, `permissions.manage`, `lists.manage`, `settings.manage` |
| Transport manager | Vehicles (`vehicles.manage`), drivers (`drivers.manage`), jobs, trips, fuel, repairs, services, tyres and batteries, incidents, documents, expenses, closing months, `expenses.review`, and viewing and exporting reports |
| Clerk | Enter trips, fuel, expenses, invoices, repairs, services, tyres and batteries, and incidents |
| Senior manager | View and export reports, open invoices, see the history |

- Super admin and administrator cannot change trips or expenses.
- Reviewing expenses is `expenses.review`. Only the transport manager holds it now.
- Only a super admin can manage administrators. An administrator can manage other users.
- `php artisan db:seed` creates the roles and permissions. It does not create users.
- `php artisan fleet:create-super-admin {email} --name= --generate` creates a super admin. Run it again for another one.

## Sign-in

There is no sign-up route and no Google sign-in. Accounts are created inside the system.

| Method | Path | Auth | Purpose |
| --- | --- | --- | --- |
| `POST` | `/api/v1/sign-in` | no | Email and password. Clerk and transport manager get a token. Super admin, administrator and senior manager get a two-step challenge or first-time setup |
| `POST` | `/api/v1/two-step` | no | Finish sign-in with a TOTP code |
| `POST` | `/api/v1/two-step/setup` | no | Confirm first-time TOTP setup |
| `POST` | `/api/v1/forgot-password` | no | Email a set-password link if the account is active |
| `POST` | `/api/v1/set-password` | no | Set a password from that link. The link works once and expires |
| `POST` | `/api/v1/sign-out` | token | End the current token |

- Two-step login is required for super admin, administrator and senior manager. It is optional for clerk and transport manager.
- Sign-in, two-step and password routes are rate limited.
- A deactivated user cannot sign in.
- Sign-in, failed sign-in and sign-out are recorded.
- Password links point at the staff app `/set-password` page.
- A signed-in user can change their language with `PUT /api/v1/language`. The sign-in answer includes `language`. Password emails use that language.

## Language and translations

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `PUT` | `/api/v1/language` | signed-in | Choose English, Sinhala or Tamil |
| `GET` | `/api/v1/translations` | signed-in | Read the email catalogue and saved overrides |
| `GET` | `/api/v1/translations/review` | signed-in | Read English, Sinhala and Tamil email strings |
| `PUT` | `/api/v1/translations` | signed-in | Change a Sinhala or Tamil string. English cannot be changed. The change is kept in the history |

## Users

Public user ids are ULIDs. Users are deactivated, never deleted.

| Method | Path | Who | Purpose |
| --- | --- | --- | --- |
| `GET` | `/api/v1/users` | `users.manage` | List users |
| `GET` | `/api/v1/users/{id}` | `users.manage` | Open one user |
| `POST` | `/api/v1/users` | `users.manage` | Create a user with name, email and role, and email a set-password link |
| `PATCH` | `/api/v1/users/{id}` | `users.manage` | Edit name, email and role |
| `POST` | `/api/v1/users/{id}/deactivate` | `users.manage` | Deactivate and end every session. An optional reason is kept in the history |
| `POST` | `/api/v1/users/{id}/reactivate` | `users.manage` | Let the user sign in again |
| `POST` | `/api/v1/users/{id}/resend-invitation` | `users.manage` | Send a new set-password link if they have not set a password |
| `POST` | `/api/v1/users/{id}/reset-two-step` | `users.manage` | Clear two-step login and end sessions |

- Creating or changing an administrator or super admin needs `administrators.manage`.
- The last active super admin cannot be deactivated or demoted.
- `RoutePermissionTest` checks every API route for every role. A signed-out visitor is asked to sign in. A role without the permission is refused.
