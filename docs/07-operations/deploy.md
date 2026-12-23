# Deployment

`main` is what runs at https://fleet.cyberlab.co.nz. The workflow and server scripts arrive with issue #15 and follow blog-interface, which runs on the same Contabo server as hirednow.co.nz.

## Kept separate on the shared server

| Item | Fleet uses |
| --- | --- |
| Linux user | `fleetdeploy`, no sudo except reloading PHP-FPM and restarting its own services |
| Folder | `/var/www/fleet` |
| PostgreSQL | Role and database `fleet` |
| Redis | Databases 7 and 8, prefix `fleet_`. Never `FLUSHALL` |
| PHP | Own PHP 8.4 pool. The default `php` is not changed |
| nginx | One new site file. Other site files are not edited |

## Needed from the owner before the first deploy

1. DNS: `A` record for `fleet.cyberlab.co.nz` to the server.
2. Run the setup script on the server as root (issue #15).
3. GitHub secrets `DEPLOY_HOST`, `DEPLOY_USER`, `DEPLOY_SSH_KEY`, `DEPLOY_KNOWN_HOSTS`.
4. A Cloudflare R2 bucket and an email sending account.
5. Repository variable `DEPLOY_ENABLED` set to `true`.
