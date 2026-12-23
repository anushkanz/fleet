# Set up on your Mac

This runs the project on your own computer, without Docker. It takes about 15 minutes. Nothing here touches the server.

**What you get today:** the empty base of the system. The API starts, connects to the database and passes its tests. There are no fleet features, screens or users yet, because development has not started.

## 1. Install the tools

You may already have most of these from the Jewellery ERP. Check first:

```bash
php -v                                  # 8.3 or newer; the server will use 8.4
php -m | grep -E '^(pdo_pgsql|redis)$'  # must print both names
composer -V
psql --version                          # 16 is best, the server's version
redis-cli ping                          # must answer PONG
git --version
```

If something is missing and you use [Homebrew](https://brew.sh):

```bash
brew install php@8.4 composer postgresql@16 redis git
brew services start postgresql@16
brew services start redis
```

| Problem | Fix |
| --- | --- |
| `php -m` does not show `redis` | `pecl install redis`, then open a new Terminal window. Laravel Herd's PHP already has it |
| `psql: command not found` after installing | `echo 'export PATH="$(brew --prefix)/opt/postgresql@16/bin:$PATH"' >> ~/.zshrc`, then open a new window |
| PostgreSQL is already running from Herd or an older version | Use that one. Do not start a second one on the same port |

## 2. Get the code

```bash
cd ~/TWG
git clone -b develop https://github.com/anushkanz/fleet.git
cd fleet
```

If `~/TWG/fleet` already has files in it, clone into another folder name instead.

## 3. Create the databases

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
php artisan migrate
```

The values in `.env` already match step 3. `.env` is private and is never put on GitHub.

## 5. Check that it works

```bash
composer test
```

All tests should pass. Then start the API:

```bash
php artisan serve
```

Open http://127.0.0.1:8000/api/v1/health. It should show:

```json
{"status":"ok","checks":{"database":"ok","redis":"ok"}}
```

Press Ctrl+C to stop it. The address http://127.0.0.1:8000 on its own shows "Not found", which is correct: there are no pages in the API.

If the Jewellery ERP is already using port 8000, start fleet with `php artisan serve --port=8010` and use 8010 in the address.

| Problem | Fix |
| --- | --- |
| `"database":"failed"` | PostgreSQL is not running, or step 3 was missed |
| `"redis":"failed"` | `brew services start redis`. If your Redis has a password, put it in `REDIS_PASSWORD` in `api/.env` |
| `could not find driver` | PHP has no `pdo_pgsql`. Use Homebrew or Herd PHP |
| Another error | Read the last lines of `api/storage/logs/laravel.log` |

Fleet uses Redis databases 7 and 8 with the prefix `fleet_`, so it does not mix with the ERP.

## 6. Staff app

The web screens are not part of `develop` yet. An empty starting page is waiting on [pull request 53](https://github.com/anushkanz/fleet/pull/53), on hold until you decide. To look at it, you need Node.js 22 and pnpm (`brew install node@22 pnpm`):

```bash
cd ~/TWG/fleet
git switch feature/2-staff-app-workspace
cd admin
pnpm install
cp apps/admin/.env.example apps/admin/.env.local
pnpm dev
```

Open http://127.0.0.1:3000. To go back: `git switch develop`.

## Get later changes

```bash
cd ~/TWG/fleet
git switch develop
git pull
cd api
composer install
php artisan migrate
```

## Remove it again

```bash
dropdb fleet
dropdb fleet_test
psql postgres -c "DROP ROLE fleet"
```

Then delete the `fleet` folder.
