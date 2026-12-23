# Decisions

| # | Date | Decision | Why |
| --- | --- | --- | --- |
| 1 | 2026-12-23 | One repository with `api/` and `admin/` | Same as the Jewellery ERP: one change, one pull request |
| 2 | 2026-12-23 | CI merges into `develop` when all checks pass, without waiting for a person | The owner asked for an automated process. The Jewellery ERP waits for the owner here |
| 3 | 2026-12-23 | The owner merges `develop` into `main`; `main` is what the server runs; versioned releases are added later | Owner's request |
| 4 | 2026-12-23 | Server method copied from blog-interface: nginx, PHP-FPM, systemd, no containers | Same shared server, already proven there |
| 5 | 2026-12-23 | API reachable only from the server itself | Smallest attack surface; no other client exists |
| 6 | 2026-12-23 | Tests run on PostgreSQL, not SQLite as in the ERP | Booking overlaps are database constraints that SQLite cannot run |
| 7 | 2026-12-23 | Two-step login for super admin, administrator and senior manager; optional for others | Approved design |
