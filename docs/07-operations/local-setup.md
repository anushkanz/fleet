# Run it on a computer

Needs PHP 8.3 or newer with the `pdo_pgsql` and `redis` extensions, Composer, PostgreSQL 16 and Redis. No Docker.

```bash
createuser fleet --createdb --pwprompt      # password: fleet
createdb -O fleet fleet
createdb -O fleet fleet_test                # emptied by every test run
cd api
composer install
cp .env.example .env
php artisan key:generate
php artisan migrate
composer test
php artisan serve
```

## Staff app

Needs Node.js 22 and pnpm.

```bash
cd admin
pnpm install
cp apps/admin/.env.example apps/admin/.env.local
pnpm dev                                    # http://127.0.0.1:3000
```
