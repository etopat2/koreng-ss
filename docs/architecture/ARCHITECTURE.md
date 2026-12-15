# KSS-MIS Architecture (Laravel, offline-first)

## 1. Shape of the system
One Laravel 13 application, three surfaces:
1. **Public site** (Blade, server-rendered, SEO, cached by the service worker). Routes: `/`, `/about`, `/news`, `/vacancies`, `/apply`, `/results`, ...
2. **Portal SPA** (Vue 3, TypeScript) mounted at `/portal/*` from `resources/views/portal.blade.php`. It is an installable PWA. It talks only to `/api/v1/*`. All offline-capable data lives in IndexedDB.
3. **JSON API** `/api/v1/*` (Sanctum bearer tokens, Policies, Form Requests, API Resources) plus the **sync endpoints** `/api/v1/sync/*`.

```
Phone/PC browser                                  Laravel server
+-----------------------------+                   +-------------------------------+
| Vue SPA (Pinia, router)     |   push/pull       | Sync controller + handlers    |
| Dexie (IndexedDB) <-> Outbox| <---------------> | Domain actions + Policies     |
| Service worker (Workbox)    |   (JSON, small)   | MySQL (ULID tables + change   |
+-----------------------------+                   |  log), queues, scheduler      |
                                                  +-------------------------------+
```

## 2. Why this design (decisions)
- Server-rendered Livewire/Inertia cannot work offline, so the staff portal is a SPA with a local database. Laravel remains the single source of truth, validation, authorisation and integrations (SchoolPay, SMS, PDF, backups).
- ULID primary keys let any device create records offline without collisions. Money receipts additionally carry a device-based number series.
- A monotonic **change log** (`sync_changes.seq`) makes pull cheap and resumable on poor links.
- Modular monolith: one folder per SRS module under `app/Domain`, shared helpers in `app/Support`. No microservices.

## 3. Backend conventions
- PHP 8.3, strict types, Laravel 13 attributes where helpful, `final` classes for Actions.
- **Actions** (`app/Domain/<Module>/Actions/*`) hold business rules; controllers and sync handlers call Actions. Never duplicate rules between REST and sync.
- **Settings**: `app/Support/Settings` typed registry (`SettingKey` enum or config), stored in `settings` table (`group`, `key`, `value` JSON, `school_id`), cached, audited, exposed at `GET /api/v1/settings/public` (safe subset) and `/api/v1/settings` (authorised). Every setting has: type, default, label, help text, validation, group, permission.
- **Tenancy**: `School` model + `BelongsToSchool` trait (global scope + auto-fill). Single school today, ready for more.
- **API**: `/api/v1`, JSON:API-style resources are not required; use Laravel API Resources with consistent envelope `{data, meta}` and error shape `{message, code, errors}` with plain-language messages.
- **Auth**: Sanctum personal access tokens issued per device at login (`POST /api/v1/auth/login` with `device_id`, `device_name`), abilities derived from roles, 30-day rolling expiry, revocable per device. Offline unlock uses a locally verified **PIN** (see SYNC_PROTOCOL section 8).
- **Authorisation**: Spatie roles/permissions, Policies per model, plus **data scopes** (a teacher sees only own classes/subjects; a parent only linked children).
- **Audit**: activity log for all create/update/delete of sensitive models and every settings change; immutable.
- **Queues/Scheduler**: database queue, `php artisan schedule:work` in dev. Jobs: SMS sending, SchoolPay sync, report PDF batches, backups, retention purge.
- **Files**: spatie medialibrary on `local`/`s3`-compatible disks; images converted to WebP/AVIF variants; chunk/resume upload endpoint in Phase 2+.
- **Config for environments**: `.env` for secrets; Settings UI for school-level values.

## 4. Frontend conventions (portal)
- TypeScript strict. Folder: `resources/js/portal/{core,ui,layouts,modules,router}`.
- **core/db**: Dexie database `kss-<schoolId>`; one table per sync collection (generated from the registry) plus `outbox`, `meta`, `conflicts`, `uploads`, `appLock`.
- **core/sync**: engine (push/pull loops, backoff, metered-data mode), HLC clock, registry, status store, conflict store.
- **core/auth**: login, token vault (encrypted with PIN key), lock screen, route guards, permission helper `can('fees.record')`.
- **core/pwa**: service worker registration, update prompt, install prompt, storage persistence request, offline banner.
- **modules/<code>**: `collections.ts` (schema + sync config), `repo.ts` (local CRUD that writes to Dexie and enqueues mutations), `pages/*.vue`, `components/*`, `stores/*`.
- Components use only the design system in `ui/`. Forms use a shared `useForm` composable with local draft saving.
- Reads come from Dexie (live queries). Writes go to Dexie + outbox. Server-only features (e.g. SchoolPay sync trigger) call the API and say clearly when offline.
- **Print/PDF**: report cards, receipts and lists render as print-optimised HTML (`@media print`, A4 and thermal 80 mm) so they print offline; server DomPDF is used for batch/email.

## 5. Service worker and caching
- The generated `vite-plugin-pwa` Workbox worker is the single service-worker strategy. It is built at `public/build/sw.js`; Laravel serves that generated artifact at `/sw.js` with root scope and aliases its hashed Workbox runtime, manifest and bundled fonts so the precache URLs resolve. The portal shell response is stateless/cacheable. `public/portal-sw.js` is retired; do not add a second handwritten worker. The generated worker precaches the production shell, applies the navigation and image/settings runtime rules below with an offline document fallback, and uses prompt-style updates so edits are not interrupted.
- Precache app shell, fonts, icons, design CSS/JS. Runtime cache: public pages (stale-while-revalidate), images (cache-first with limit), API GETs for settings (stale-while-revalidate).
- `navigateFallback` to the portal shell for `/portal/*` and an offline page for public routes.
- Background sync is best-effort (Safari lacks it): the engine also syncs on `online`, on app focus, on a timer, and by manual "Sync now".
- Update strategy: prompt the user ("Update ready") and apply on next open; never reload mid-edit.

## 6. Data conventions
- ULID PKs (`HasUlids`), `school_id`, `version` (int, incremented on every change), `created_by`, `updated_by`, `deleted_at`.
- Money: integer UGX (no decimals) stored as `bigint`. Never floats.
- Dates stored UTC; displayed in Africa/Kampala. Academic dates stored as dates.
- Enumerations as PHP backed enums + TS union types generated by `php artisan types:generate` (or a documented script).
- Ledger tables are append-only (DB triggers or model guards plus tests).

## 7. Testing strategy
- **Pest** feature tests for every endpoint, policy and action; unit tests for grading, fees, receipt numbering, sync merge.
- **Vitest** for sync engine, HLC, outbox, repo layer using fake-indexeddb.
- **Playwright** end-to-end with offline mode (`context.setOffline(true)`) for: login + PIN unlock, create record offline then sync, conflict resolution, install/update flow, key public pages on throttled 3G.
- **Quality gates**: Pint, Larastan level 6+, ESLint, vue-tsc, Lighthouse (PWA >= 90, performance >= 85 on mobile for the public home), axe accessibility checks.

## 8. Deployment target (Phase 5)
Ubuntu VPS (nginx, PHP-FPM 8.3, MySQL 8, Supervisor for queue, cron for scheduler), HTTPS via Let's Encrypt, daily DB + storage backups with off-site copy, uptime monitor. Optional later: school LAN mini-server running the same app and syncing to the cloud (OFF-13).
