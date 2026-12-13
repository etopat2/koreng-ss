# Koreng Secondary School Platform

Laravel 13 school management platform and public website for Koreng Secondary School, Bukedea, Uganda. The staff portal will be a Vue PWA designed to keep working offline; the public website uses Blade.

## Developer setup (six steps)

1. Install PHP 8.3+, Composer, Node 22+, npm and MySQL 8 (or use the SQLite defaults for local development).
2. Install dependencies: `composer install` and `npm ci`.
3. Copy `.env.example` to `.env` (`Copy-Item .env.example .env` in PowerShell).
4. Create an application key: `php artisan key:generate`.
5. Prepare the database and build assets: `php artisan migrate` and `npm run build`.
6. Run `composer dev` to serve Laravel and `npm run dev` in a second terminal for Vite.

For SQLite, make sure `database/database.sqlite` exists before migrating. Change `DB_CONNECTION`, `DB_*`, queue, cache and session settings in `.env` for a local MySQL setup. Keep SchoolPay, SMS and backup credentials empty until those integrations are configured.

Before running browser tests for the first time, install Chromium with `npx playwright install chromium`.

## Quality commands

- `composer test` — Pest feature and unit tests
- `composer lint` — Pint check
- `composer analyse` — Larastan at level 6
- `composer check` — lint, static analysis and tests
- `npm run lint` — ESLint, with warnings treated as errors
- `npm run typecheck` — strict TypeScript and Vue type check
- `npm run test` — Vitest
- `npm run e2e` — Playwright Chromium smoke test
- `npm run build` — Vite production build

## Phase 1 operations

- Start at `/portal/setup` to complete the school setup wizard. The public site starts at `/`.
- Read [the Phase 1 user guide](docs/USER_GUIDE_PHASE_1.md), [requirements coverage](docs/qa/phase-1/COVERAGE.md), [route authorization matrix](docs/qa/phase-1/AUTHZ-MATRIX.md), and [backup/restore runbook](docs/runbooks/BACKUP_RESTORE.md).
- `php artisan kss:backup` creates a database and storage archive under `storage/app/backups`. `php artisan kss:restore <archive>` restores it after confirmation.
- `php artisan kss:demo-seed` creates sample classes, staff, news and a private album in local or staging only. Demo staff use the `demo-*` usernames and must change their generated password; this command does not set a shared demo password.
- Phase 1 QA results and owner verification items are in `docs/qa/phase-1/SUMMARY.md`.

## Project map

- `app/Domain/<Module>/` — modular business domains
- `app/Support/` — shared tenancy, settings, sync, SMS, PDF and money helpers
- `app/Http/Controllers/Api/V1/` — versioned JSON API
- `app/Http/Controllers/Web/` — public website controllers
- `resources/js/portal/` — Vue portal core, UI, layouts, modules and router
- `resources/js/public/` — public-site TypeScript islands
- `resources/views/public/` and `resources/views/portal.blade.php` — Blade surfaces
- `tests/Feature`, `tests/Unit`, `tests/e2e` — PHP and browser tests

## Working through the prompt pack

Read `AGENTS.md` and the documents named by each prompt. Use the order in [`prompts/README.md`](prompts/README.md) and the index in [`prompts/INDEX.md`](prompts/INDEX.md). Create the branch named by the prompt, state the plan before editing, implement one logical change, run its definition-of-done checks, review `git diff`, and do not push or deploy.

## Project references

- [Build plan](docs/BUILD_PLAN.md)
- [Architecture](docs/architecture/ARCHITECTURE.md)
- [Sync protocol](docs/architecture/SYNC_PROTOCOL.md)
- [Design system](docs/design/DESIGN_SYSTEM.md)
- [Brand](docs/design/BRAND.md)
- [Uganda grading and reports](docs/uganda/GRADING_AND_REPORTS.md)
- [SRS addendum](docs/srs/SRS-ADDENDUM-v0.2.md)
