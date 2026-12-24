# Set up on your Mac

This runs the project on your own computer, without Docker. It takes about 15 minutes. Nothing here touches the server.

GitHub settings for the build loop are in [github-setup.md](github-setup.md).

**What you get today:** the API starts, connects to the database and passes its tests. Roles and permissions can be seeded, a super admin is created from the command line, files stay on the local disk, Horizon can run the queues, the staff app has sign-in, users, lists, settings and help, full-system tests can start the API and staff app together, and the deploy scripts are in the repository. The server is not deployed from this Mac.

This Mac already has the tools, the `~/TWG/fleet` folder, Node.js 22 and the `fleet` databases. Start at [If this folder already exists](#if-this-folder-already-exists).

## 1. Install the tools

You may already have most of these from the Jewellery ERP. Check first:

```bash
php -v                                  # 8.3 or newer; the server will use 8.4
php -m | grep -E '^(pdo_pgsql|redis)$'  # must print both names
composer -V
psql --version                          # 16 is best, the server's version
redis-cli ping                          # must answer PONG
git --version
node -v                                 # 22 or newer, for the staff app
```

If something is missing and you use [Homebrew](https://brew.sh):

```bash
brew install php@8.4 composer postgresql@16 redis git node@22 pnpm
brew services start postgresql@16
brew services start redis
```

This Mac currently runs PostgreSQL **15.18** from Homebrew. That is enough for local work. Prefer 16 when you next upgrade, because the server will use 16.

Node.js 22 is already installed here with nvm (`nvm use 22`). `node -v` must print `v22` or newer. Node 20 is too old for the staff app.

| Problem | Fix |
| --- | --- |
| `php -m` does not show `redis` | `pecl install redis`, then open a new Terminal window. Laravel Herd's PHP already has it |
| `psql: command not found` after installing | `echo 'export PATH="$(brew --prefix)/opt/postgresql@16/bin:$PATH"' >> ~/.zshrc`, then open a new window |
| PostgreSQL is already running from Herd or an older version | Use that one. Do not start a second one on the same port |
| `node -v` prints 20 | `nvm use 22`, or `brew install node@22` and put that Node first on `PATH` |

## 2. Get the code

```bash
cd ~/TWG
git clone -b develop https://github.com/anushkanz/fleet.git
cd fleet
```

### If this folder already exists

Do not clone again. Switch the existing folder to `develop`:

```bash
cd ~/TWG/fleet
git fetch origin
git switch develop
git pull --ff-only origin develop
```

## 3. Create the databases

Skip this step if `psql -d postgres -c '\l'` already lists `fleet` and `fleet_test`.

```bash
psql postgres -c "CREATE ROLE fleet LOGIN PASSWORD 'fleet' CREATEDB"
createdb -O fleet fleet
createdb -O fleet fleet_test
```

`fleet` holds your local data. `fleet_test` is emptied every time the tests run, so never keep anything in it. This password is for your computer only.

## 4. Set up the API

```bash
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
php artisan fleet:create-super-admin you@example.com --name="Your name" --generate
```

The values in `.env` already match step 3. `.env` is private and is never put on GitHub. `--seed` creates the staff roles and permissions. It does not create a user. The command prints a password once; store it yourself. Run the command again to create another super admin. Files stay on the local disk until production uses R2. Queues use Redis through Horizon.

After the API or its routes change, regenerate the OpenAPI document and the typed client from the repo root:

```bash
php scripts/generate-openapi.php
(cd admin/packages/api-client && pnpm run generate)
```

## 5. Check that it works

```bash
composer test
```

All tests should pass. Then start the API:

```bash
php artisan serve
```

Keep the API running, and in other Terminal windows start the queue worker and the scheduler:

```bash
php artisan horizon
php artisan schedule:work
```

`schedule:work` records a heartbeat every minute. Until that first heartbeat, health shows `"scheduler":"failed"`. You can record one immediately with `php artisan fleet:scheduler-heartbeat`.

Open http://127.0.0.1:8000/api/v1/health. It should show:

```json
{"status":"ok","checks":{"database":"ok","redis":"ok","scheduler":"ok"}}
```

Press Ctrl+C to stop each process. The address http://127.0.0.1:8000 on its own shows "Not found", which is correct: there are no pages in the API. The Horizon dashboard is closed; failed jobs are listed through the API.

If the Jewellery ERP is already using port 8000, start fleet with `php artisan serve --port=8010` and use 8010 in the address.

| Problem | Fix |
| --- | --- |
| `"database":"failed"` | PostgreSQL is not running, or step 3 was missed |
| `"redis":"failed"` | `brew services start redis`. If your Redis has a password, put it in `REDIS_PASSWORD` in `api/.env` |
| `"scheduler":"failed"` | Run `php artisan schedule:work`, or `php artisan fleet:scheduler-heartbeat` once |
| `could not find driver` | PHP has no `pdo_pgsql`. Use Homebrew or Herd PHP |
| Another error | Read the last lines of `api/storage/logs/laravel.log` |

Fleet uses Redis databases 7 and 8 with the prefix `fleet_`, so it does not mix with the ERP.

## 6. Staff app

Keep the API running in one Terminal window and use a second one. You need Node.js 22 or newer and pnpm:

```bash
cd ~/TWG/fleet/admin
pnpm install
cp apps/admin/.env.example apps/admin/.env.local
pnpm dev
```

Open http://127.0.0.1:3000. Sign in with the super admin email and the password the command printed. First sign-in asks you to set up two-step login. If you started the API on another port, change `API_BASE_URL` in `apps/admin/.env.local`. If the Jewellery ERP is using port 3000, start with `PORT=3010 pnpm --filter @fleet/admin dev` and open http://127.0.0.1:3010.

## Get later changes

```bash
cd ~/TWG/fleet
git switch develop
git pull
cd api
composer install
php artisan migrate --seed
cd ../admin
pnpm install
```

## Remove it again

```bash
dropdb fleet
dropdb fleet_test
psql postgres -c "DROP ROLE fleet"
```

Then delete the `fleet` folder.
