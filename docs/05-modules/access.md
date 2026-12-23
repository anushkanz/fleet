# Access

Roles, permissions and staff sign-in. The staff app screens come later.

| Role | Permissions |
| --- | --- |
| Super admin | Everything an administrator has, plus `administrators.manage` |
| Administrator | `users.manage`, `permissions.manage`, `lists.manage`, `settings.manage` |
| Transport manager | Vehicles, drivers, jobs, trips, fuel, repairs, documents, expenses, closing months, and `expenses.review` |
| Clerk | Enter trips, fuel, expenses and invoices |
| Senior manager | View and export reports, open invoices, see the history |

- Super admin and administrator cannot change trips or expenses.
- Reviewing expenses is `expenses.review`. Only the transport manager holds it now.
- Only a super admin can manage administrators. An administrator can manage other users later.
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
- Password links point at the staff app `/set-password` page. That screen is a later issue.
