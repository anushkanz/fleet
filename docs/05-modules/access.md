# Access

Roles and permissions for staff accounts. Sign-in is a later issue. There are no access routes yet.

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
