# Backups

Encrypted daily backups of the database and uploaded files.

| Command | Who | Purpose |
| --- | --- | --- |
| `php artisan fleet:backup` | The scheduler, or a system administrator | Write an encrypted backup |
| `php artisan fleet:restore {archive} --confirm` | A system administrator | Restore the database and uploaded files |
| `php artisan fleet:backup-restore-test` | A system administrator, this Mac, or CI | Back up, restore into a scratch database, and log the result |
| `bash scripts/restore-backup.sh {archive}` | A system administrator | Same restore as `fleet:restore --confirm` |

- The daily backup runs at 02:00 Asia/Colombo.
- A backup includes the database and the uploaded files.
- Backups are encrypted with `BACKUP_ENCRYPTION_KEY` in `.env`.
- Backups are kept for 30 days. On the local disk, older files are removed after each backup. On R2, a 30-day lifecycle on the backup bucket does that, because the app cannot delete from that account.
- Until deploy is enabled, `BACKUP_FILESYSTEM=local` keeps archives in `storage/app/private/backups`.
- Production uses a separate R2 account: `BACKUP_R2_*`. Those keys can write and read. They cannot delete.
- A system administrator is an administrator or a super admin.
- Restore needs `--confirm`. The restore test writes `storage/logs/backup-restore.log`.
- The live R2 backup waits until deploy is enabled. The loop does not add those secrets or touch the server.
