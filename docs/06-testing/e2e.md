# Full-system tests

Playwright runs against the real API and staff app. `scripts/e2e-setup.sh` starts both without Docker. The API uses PHP's built-in server so it keeps the e2e database settings. The staff app runs in development mode so session cookies work on HTTP. A local `api/.env` is put aside for the run and restored afterwards.

| | |
| --- | --- |
| Database | `fleet_e2e`, emptied at the start of a run |
| API | http://127.0.0.1:8120 |
| Staff app | http://127.0.0.1:3120 |
| Data | Made-up names and `@example.test` emails only |

The journey:

1. Create a super admin with `php artisan fleet:create-super-admin --generate`
2. Sign in and finish two-step setup
3. Create a clerk
4. Open the set-password link from the mail log
5. The clerk sets a password and signs in

CI runs this suite on a pull request that touches more than one part (`api`, `admin`, `docs`, `e2e`, `scripts`, `.github`), on the nightly schedule, and when `develop` is tested again after a merge.

```bash
cd e2e
pnpm install
pnpm exec playwright install chromium
pnpm test
```
