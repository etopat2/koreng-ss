# AGENTS.md - Koreng Secondary School Platform (KSS-MIS + public website)

Read this file fully before any task. Keep it short in your head, and open the linked docs when a task needs detail.

## What we are building
A Laravel web app for Koreng Secondary School (Bukedea, Uganda): a public marketing website plus a school management portal (admissions, fees/SchoolPay, assessment, report cards, results, staff, recruitment, learning materials, SMS). It is a **PWA and offline-first** because rural internet is intermittent. Users are mostly non-technical teachers and clerks on cheap Android phones and 10 school PCs.

## Source-of-truth order (when documents disagree, the higher one wins)
1. `docs/srs/SRS-ADDENDUM-v0.2.md` (owner decisions after SRS v0.1)
2. `docs/architecture/ARCHITECTURE.md` and `docs/architecture/SYNC_PROTOCOL.md`
3. `docs/design/DESIGN_SYSTEM_V2_MODERN.md` (wins over `DESIGN_SYSTEM.md` where they differ), `docs/design/DESIGN_SYSTEM.md` and `docs/design/BRAND.md`
4. `docs/uganda/GRADING_AND_REPORTS.md`
5. `docs/srs/SRS-v0.1-owner-edited.md` (requirements by ID, e.g. `grep -n "FR-FIN" docs/srs/*.md`). Its section 11 (React/Supabase) is superseded by ARCHITECTURE.md.

## Stack (do not swap without asking)
Laravel 13 (PHP 8.3+), MySQL 8 (tests may use SQLite in memory), Pest, Larastan, Pint. Portal SPA: Vue 3 + TypeScript + Vite + Pinia + vue-router + Tailwind CSS + Dexie (IndexedDB) + vite-plugin-pwa (Workbox). Public site: Blade + Tailwind + small TypeScript islands. Auth: Laravel Sanctum device tokens. Roles: spatie/laravel-permission. Audit: spatie/laravel-activitylog. Media: spatie/laravel-medialibrary. Spreadsheets: maatwebsite/excel. PDF (server batch): barryvdh/laravel-dompdf. E2E: Playwright. Unit (TS): Vitest + fake-indexeddb.

## Non-negotiable rules
1. **Offline-first**: every staff workflow marked offline-capable in the SRS must read and write the local IndexedDB first and sync later via the outbox. Never block a teacher/clerk workflow on the network. Always show honest sync state.
2. **Configurable, not hard-coded**: anything a school official could ask "can we change that?" lives in Settings (DB), is editable in the UI, and has sensible Uganda defaults seeded. Hard-code only legal/security constants. Feature switches: boarding, SMS, A-level, library, health, inventory, transport, alumni, donations.
3. **Plain language UX** for non-technical users: no jargon, no raw errors, 5-tap rule, guided wizards, confirmation text that says exactly what will happen, undo where possible. Follow `docs/design/DESIGN_SYSTEM.md` exactly (tokens, components, spacing, tone). Do not invent new colours or fonts.
4. **Money and marks are sacred**: financial ledger is append-only (corrections are reversing entries); approved/locked marks cannot be edited without an audited unlock; receipt numbers are collision-free offline (device code + sequence).
5. **Security and privacy**: server-side authorisation for every endpoint (Policies), row scoping by role, validation via Form Requests, no secrets in the browser, minors' data protected (Uganda Data Protection and Privacy Act, 2019), audit every sensitive action.
6. **IDs and tenancy**: all syncable tables use ULID primary keys generated client- or server-side, a `school_id` column via the `BelongsToSchool` trait, `version`, soft deletes, and timestamps.
7. **Tests with every change.** No feature is done without tests (Pest feature/unit tests, Vitest for client logic, Playwright for offline flows when the prompt says so).
8. **Small, reviewable commits.** One logical change per commit, conventional commit messages (`feat(fees): ...`).

## Folder map (modular monolith, one module per SRS code)
- `app/Domain/<Module>/` Models, Actions, Policies, Data (DTOs), Sync handlers. Modules: Settings, Identity, Cms, Recruitment, Admissions, Students, Staff, Academics, Assessment, Reporting, Fees, Learning, Communication, Boarding.
- `app/Support/` Tenancy, Settings, Sync, Sms, Pdf helpers.
- `app/Http/Controllers/Api/V1/` JSON API for the SPA and sync. `app/Http/Controllers/Web/` public site controllers.
- `resources/views/public/` Blade public site. `resources/views/portal.blade.php` SPA shell.
- `resources/js/portal/` SPA: `core/` (api, auth, db, sync, pwa), `ui/` (design-system components), `layouts/`, `modules/<module>/` (pages, stores, collections), `router/`.
- `resources/js/public/` small public-site islands. `resources/css/` tokens and Tailwind layers.
- `tests/Feature`, `tests/Unit`, `tests/e2e` (Playwright), `resources/js/portal/**/*.test.ts` (Vitest).
- `database/seeders/` Uganda defaults: levels S1-S6, subjects, 3 grading schemes, 4 report formats, roles, houses placeholders, calendar.

## Commands (created in prompt 1.01; keep them working)
`composer test` (Pest) · `composer lint` (Pint check) · `composer analyse` (Larastan) · `npm run lint` · `npm run typecheck` (vue-tsc) · `npm run test` (Vitest) · `npm run e2e` (Playwright) · `npm run build` · `composer check` (runs all the quick checks).

## How to work on a prompt
1. Read the prompt, the docs it names, and `git status`. State a short plan (files, tables, endpoints, screens) before editing.
2. Implement in small steps; keep the app running (`composer dev`).
3. Run the checks listed in the prompt's "Definition of done". Fix failures yourself; do not skip or weaken tests.
4. Finish with a report: what changed, how to try it (URLs, logins, seeded data), tests added, known gaps, and questions for the owner. Do not push or deploy.
5. If a requirement is ambiguous or a Uganda-specific rule is uncertain, make the value **configurable**, seed a sensible default, note it in `docs/OPEN_QUESTIONS.md`, and continue.

## Dev environment
Windows 11 + XAMPP (PHP 8.5.x, MySQL via XAMPP), project at `C:\xampp\htdocs\koreng-ss`, VS Code. Rules:
- PHP binary: `C:\Users\Dell\.config\herd-lite\bin\php.exe`; run `Set-ExecutionPolicy Bypass -Scope Process -Force` and then `. .\scripts\use-php.ps1` in PowerShell to add it to the current session's `PATH` and confirm the version.
- All composer/npm scripts must work on Windows (no pcntl/pail, no bash-only syntax; use cross-env or small node scripts).
- If a package does not yet support PHP 8.5, do NOT downgrade PHP or fork silently. Stop, report the conflict and the version constraint, and propose the smallest option (newer release, maintained alternative, documented workaround).
- Playwright and Vitest must run on Windows; use forward slashes in config paths.

## External integrations (SchoolPay, SMS): build fully, keep dormant behind live switches
Each integration has (a) a complete, tested adapter, (b) a **simulation/manual mode that is the default**, (c) settings in the UI for every key/password/URL, stored encrypted and write-only, and (d) a **live switch** (`schoolpay.live_enabled`, `sms.live_enabled`, default OFF) guarded by a readiness check, a successful test call and admin password re-entry. Day-to-day workflows (manual fee recording by the bursar, SMS shown as "not sent - live SMS is off") must work completely with the switches OFF and must not depend on live code. Never log or return secrets.

## UI quality bar (non-negotiable)
Every screen must look like a modern, premium product (Dawn UI): refined spacing, fluid type, glass/gradient surfaces, purposeful motion, dark mode, delightful micro-interactions, and no default-looking controls. Review every UI change with screenshots at 360/768/1280 px in light and dark and score it (see v2 doc section 8); anything below 4/5 is fixed before you report done. Keep it fast: CSS/SVG first, tiny JS, budgets in the v2 doc, `prefers-reduced-motion` and data-saver respected.

## Tone of UI copy
Warm, plain English, short sentences, school-friendly ("Marks saved on this phone. They will upload when you are online."). Motto: "Unity Fosters Change".
