# Database and file backup / restore

`php artisan kss:backup` creates `storage/app/backups/koreng-YYYYMMDD-HHMMSS.zip`. The archive contains a SQL database dump, a ZIP of persisted `storage/app` files, and a small manifest. Backups older than `KSS_BACKUP_RETENTION_DAYS` (30 days by default) are removed after a successful backup. Framework cache, logs and previous backup archives are excluded from the storage archive.

Run backups daily and copy the ZIP to an off-site location with access restricted to the school administrator. A local backup on the same computer does not protect against theft or disk failure. Confirm the ZIP exists and record its size after each scheduled run.

```powershell
php artisan kss:backup
```

Restore requires a backup inside `storage/app/backups`. It replaces the current database and restores files, so stop staff access and take a fresh backup first. The command asks before it proceeds; `--force` skips that prompt for a controlled scripted restore.

```powershell
php artisan kss:restore storage/app/backups/koreng-YYYYMMDD-HHMMSS.zip
```

The restore implementation supports SQLite directly and MySQL through the `mysql` client. On Windows XAMPP, the client is found on `PATH` or under `C:\xampp\mysql\bin`. Keep database credentials in `.env`; the password is passed through the process environment and is not written into command arguments or logs. A failed MySQL restore should be investigated before staff return to the system.

## Restore drill

At least once per term, restore a recent archive into a separate test database and storage folder, then verify school settings, users, published pages and file counts. Never use the production database for a drill. The automated feature test performs a SQLite backup/delete/restore round trip and checks a stored file. The school owner must still demonstrate a MySQL restore on the intended production host before go-live.

After a real restore, clear application caches and ask users to sign in again:

```powershell
php artisan optimize:clear
```

The restore command deliberately does not clear active sessions or caches automatically; do that after the restored state is verified.
