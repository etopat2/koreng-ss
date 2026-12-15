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
# Daily backup and witnessed restore

Laravel schedules `kss:backup` daily at 02:30 in `APP_TIMEZONE` (set this to `Africa/Kampala` for the school). Keep the scheduler running continuously (`php artisan schedule:work` for a local check; configure the host scheduler in production). Backups are written to `storage/app/backups`; the default local retention is 30 days. Monitor free disk space and copy archives to a separately controlled off-site destination using the host's approved S3-compatible backup job or `rclone`. Keep destination credentials out of the app and repository.

## Witnessed MySQL restore before go-live

1. Choose the latest archive and record its filename, size, timestamp and SHA-256 (`Get-FileHash <archive> -Algorithm SHA256` on Windows, `sha256sum <archive>` on Linux).
2. On the proposed production host, create a temporary empty MySQL database and a temporary account with rights only to that database. Do not point the restore at the live application database.
3. Restore into that temporary database using the host's standard MySQL restore procedure and a copy of the archive. The application `kss:restore` command targets the configured database, so it must not be used for this isolated rehearsal unless the app is configured against the temporary database.
4. Compare table counts and selected school, user, CMS and settings records with the source backup. Extract `storage.zip` into an isolated directory and compare file counts and SHA-256 hashes. Record operator, witness, host, duration, counts, checksums and any differences below.
5. Verify the restored site and portal using test accounts, then remove the temporary database, account and extracted files. Keep the signed rehearsal record with the backup log.

### Restore rehearsal record

Pending owner/operator witnessed restore on a separate MySQL database. Fill this section during the rehearsal: date/time (Kampala), operator, witness, archive + SHA-256, host, elapsed time, table counts, storage file count/checksum result, discrepancies and cleanup confirmation.

