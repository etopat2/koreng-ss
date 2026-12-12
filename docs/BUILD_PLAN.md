# Koreng SS build plan

**Orientation date:** 12 Dec 2026  
**Branch:** `chore/0.01-orientation`  
**Status:** planning only; this is a proposed target, not an inventory of tables or modules already implemented.

## 1. Repository and toolchain found

| Area | Found | Comparison with `AGENTS.md` / plan |
|---|---|---|
| PHP / Laravel | PHP 8.5.13 CLI; Laravel Framework 13.46.0 | Meets the PHP 8.3+ and Laravel 13 targets. |
| Composer constraints | `php: ^8.3`, `laravel/framework: ^13.17` | Compatible with the target. Composer installed direct packages include Laravel Tinker 3.2.0, Pest 5.4.0, Pest Laravel plugin 5.0.1, Pint 1.32.3 and Faker 1.24.1. |
| Node / npm | Node v22.23.2; npm 12.2.1 | Runtime versions found; the prompt pack does not set a different Node requirement. |
| Frontend packages | Vite 8.4.2, Tailwind 4.3.5, Laravel Vite plugin 3.2.1, concurrently 10.1.0 | Vue 3, TypeScript, Pinia, vue-router, Dexie, Workbox/vite-plugin-pwa, Lucide, Vitest, fake-indexeddb, Playwright and ESLint are not yet in `package.json`/installed. Only `build` and `dev` npm scripts exist. `@laravel/multiplex` is optional and unmet. |
| Backend packages | Only Laravel skeleton packages plus Pest/Pint | Sanctum, Spatie Permission, Activitylog, Medialibrary, Laravel Excel, DomPDF and Larastan are not present. `composer.json` has no `lint`, `analyse` or `check` scripts; `test` exists. |
| App structure | `routes/web.php` has only `/` -> `welcome`; `routes/console.php` has the default `inspire` command. Config is Laravel defaults, with SQLite default and MySQL/MariaDB connections available. `config/app.php` timezone is UTC. | No `/portal`, API, sync, module, tenancy, settings or PWA implementation exists. Set display dates to Africa/Kampala while retaining UTC storage per architecture. |
| Database and tests | Three Laravel default migrations (users, cache, jobs); one example Feature test and one example Unit test. `tests/Pest.php` binds Feature tests; `phpunit.xml` configures SQLite `:memory:`. | No domain schema, seeds, Vitest or Playwright setup exists. |
| Prompt pack | `prompts/INDEX.md` and README plus phase prompts 0–5. | Delivery order agrees with the addendum: foundations first, then admissions/fees, academics, people/resources, and reporting/extras. |

The installed framework packages and npm packages were inspected from lockfiles/installed tooling; `.env` values were not needed for this plan. The existing project is a clean Laravel skeleton, not a partial KSS implementation.

## 2. SRS modules to domain plan

Folder names follow `AGENTS.md`. Table and collection names below are suggested design targets inferred from SRS requirements; migrations and `config/sync.php` will establish the authoritative names. A sync collection is only needed for data used offline; public pages and reports can instead be cached or computed. Shared sync infrastructure is planned in prompts `1.07` and `1.08` (`sync_mutations`, `sync_changes`, conflicts, outbox and metadata).

| Code | Domain folder | Main tables (proposed) | Sync collections (proposed) | Prompt IDs |
|---|---|---|---|---|
| SET | `app/Domain/Settings/` | `schools`, `settings`, `academic_years`, `terms`, `levels`, `streams`, `subjects`, `houses`, `clubs`, `grading_schemes`, `report_formats` | `settings` (authorized safe subset), `academic_years`, `terms`, `levels`, `streams`, `subjects`, `houses`, `clubs`, `grading_schemes`, `report_formats` | `1.04`, `1.09`, `1.10` |
| WEB | `app/Domain/Cms/` | `pages`, `news_posts`, `galleries`, `media`, `public_downloads`, `partners`, `site_enquiries` | Usually none for visitors (service-worker cache); optionally `pages`, `news_posts` for authorized offline editing | `1.11`, `1.12` |
| IAM | `app/Domain/Identity/` | `users`, role/permission pivots, `devices`/tokens, `delegations`, `activity_log` | No general user/role sync; device/bootstrap metadata only. Identity and authorization remain server-authoritative. | `1.05` |
| REC | `app/Domain/Recruitment/` | `vacancies`, `job_applications`, `application_documents`, `interviews`, `interview_scores`, `candidate_letters`, `talent_pool_entries` | `vacancies` (read/cache), `job_applications`, `interviews`, `interview_scores` (scoped and permissioned) | `1.12`, `4.03` |
| ADM | `app/Domain/Admissions/` | `admission_intakes`, `admission_applications`, `applicant_guardians`, `admission_reviews`, `admission_documents`, `admission_letters` | `admission_intakes`, `admission_applications`, `admission_reviews` (sensitive, scoped); uploads queue for documents | `2.02` |
| STU | `app/Domain/Students/` | `students`, `guardians`, `student_guardians`, `enrolments`, `student_class_histories`, `student_attendance`, `welfare_notes` | `students`, `guardians`, `student_guardians`, `enrolments`, `student_attendance`; restricted records encrypted on device | `2.01`, `3.01` |
| STF | `app/Domain/Staff/` | `staff`, `staff_documents`, `staff_attendance_events`, `leave_requests`, `leave_balances`, `duty_assignments` | `staff` (role-limited), `staff_attendance_events` (append-only), `leave_requests`, `duty_assignments` | `4.01`, `4.02` |
| ACA | `app/Domain/Academics/` | `classes`, `streams`, `teaching_allocations`, `periods`, `timetable_entries`, `schemes_of_work`, `syllabus_coverage` | `classes`, `teaching_allocations`, `timetable_entries`, `schemes_of_work`, `syllabus_coverage` | `3.01`, `5.04` |
| ASM | `app/Domain/Assessment/` | `assessments`, `assessment_targets`, `marks`, `moderation_records`, `exam_sessions`, `exam_candidates` | `assessments`, `marks`, `moderation_records`, `exam_sessions`; marks use `locked_after_approval` | `3.02`, `3.06` |
| RPT | `app/Domain/Reporting/` | `grading_runs`, `subject_results`, `report_cards`, `report_comments`, `report_verifications` | `subject_results`, `report_cards` (approved snapshots, scoped); `report_comments` | `3.03`, `3.04` |
| PUB | `app/Domain/Reporting/Publication/` (proposed subdomain; SRS has no separate published-results folder) | `result_publications`, `result_corrections`, `result_access_logs`, `result_check_credentials` | `result_publications`, `result_corrections` for staff; student result lookup stays policy-checked and is not bulk-synced to public devices | `3.05` |
| FIN | `app/Domain/Fees/` | `fee_items`, `fee_structures`, `invoices`, `ledger_entries`, `payments`, `receipts`, `bursaries`, `sponsors`, `cashups`, `reconciliation_exceptions` | `fee_structures`, `invoices` (server-authoritative), `payments`, `receipts`, `ledger_entries` (append-only), `cashups` | `2.03`, `2.04`, `2.05` |
| LRN | `app/Domain/Learning/` | `learning_resources`, `resource_access`, `assignments`, `submissions`, `feedback` | `learning_resources` metadata, `assignments`, `submissions`, `feedback`; file blobs use the uploads queue | `4.04`, `4.05` |
| COM | `app/Domain/Communication/` | `notices`, `notice_recipients`, `message_templates`, `sms_messages`, `calendar_events`, `conversations`, `messages` | `notices`, `notice_recipients`, `calendar_events`, `conversations`, `messages`; SMS delivery status is server-authoritative | `2.06`, `4.06` |
| OPT | `app/Domain/Boarding/` for boarding; later optional features get their own domain folder as implemented | `dormitories`, `beds`, `bed_allocations`, `exeats`, `hostel_roll_calls`, `boarding_welfare_logs`; future optional tables for library, health, inventory, transport, clubs/sports, alumni/donations | `dormitories`, `beds`, `bed_allocations`, `exeats`, `hostel_roll_calls` (restricted; only active when enabled) | `2.07`, `5.03` |
| REP | `app/Domain/Reporting/` | `saved_report_definitions`, `report_runs`, `data_quality_items`, `year_closures`; most dashboard/report values are computed from domain records | `saved_report_definitions`, `year_closures`/archive metadata where needed; aggregates are computed and not copied to every device | `5.01`, `5.02` |

Cross-cutting build prompts: `1.01` establishes tooling and gates; `1.07` and `1.08` build sync server/client infrastructure used by all offline-capable collections; `1.13`, `2.08`, `3.07`, `4.07` and phase 5 hardening/go-live prompts cover validation and release quality. The module prompt IDs are taken from `prompts/INDEX.md`; future optional modules should add collections only when an offline workflow requires them.

## 3. Offline-first risks and mitigations

| Risk | Mitigation in the design/build |
|---|---|
| Acknowledged work is lost or duplicated after weak links, reloads or retries. | Commit record changes and outbox entries in one Dexie transaction; use mutation IDs for idempotency, FIFO batches, resumable cursors, bounded retries and visible stuck-item repair. Exercise reconnect and replay scenarios in Vitest and Playwright. |
| Two devices edit the same field, or clocks are wrong; marks and identity can be corrupted. | Use HLC field stamps and server clock-skew handling; apply per-collection strategies (field merge, append-only, locked after approval, server authoritative, manual review). Require audited unlock for approved marks and explicit conflict resolution for identity fields. |
| Offline money entry creates receipt collisions or ledger drift. | Use device code plus durable sequence for provisional receipt IDs, then server canonical validation; model ledger writes as append-only/reversals, integer UGX, deduplicate SchoolPay callbacks, and reconcile imports/cash-up. |
| Sensitive student, guardian, staff or health data is exposed on a shared/borrowed phone. | Scope data by role and assigned class, minimize downloaded collections, encrypt sensitive IndexedDB payloads, PIN-lock device token, expire/revoke devices, and audit access/exports. Test lock and revocation flows. |
| Background sync is missing or unreliable on a browser/device. | Treat service-worker background sync as best-effort; also sync on online, focus, timer and manual action. Cache the app shell and provide a clear offline banner and status badge. |
| Metered data, storage limits and large uploads make the app slow or unusable. | Keep payloads incremental and small; compress images on-device, queue resumable uploads, defer large files on metered mobile data and expose storage/sync state. Test on throttled connections and low-storage cases. |
| Offline snapshots become stale after permissions, settings or feature switches change. | Include scope/version metadata and settings snapshot refresh; enforce every permission again on the server per mutation and evict records when scope changes. Show stale/queued state honestly. |
| Laravel/SQLite behavior differs from production MySQL for append-only constraints, indexes and concurrency. | Design migrations for both supported test SQLite and MySQL 8, isolate DB-specific protections, and verify critical concurrency and unique-key behavior against MySQL before go-live. |
| Domain breadth overwhelms a small build team and modules duplicate business rules across API/sync. | Keep a modular monolith; put rules in Domain Actions called by both HTTP and sync handlers, follow prompt order, keep modules behind switches and pilot one class/workflow per release. |

## 4. Questions for the owner

1. What are the red and royal-blue T-shirt groups called (houses, clubs, sports or class groups), and what colours/names should be seeded? The addendum says the meaning is not yet known, so leave the values configurable.
2. Which SchoolPay technical contract and credentials can be provided for prompt `2.05`? Keep all credentials in encrypted Settings/`.env`; the prompt pack calls for current provider documentation before integration.
3. Which SMS aggregator account/provider and sender-ID registration are available? `sms.enabled` should remain off until credentials are configured.
4. Which real staff member should review the seeded Uganda grading/report defaults before they are used for live marks? `docs/uganda/GRADING_AND_REPORTS.md` says the values must remain editable and be confirmed against current UNEB/NCDC guidance.

## AGENTS.md rules read

1. “Offline-first: every staff workflow marked offline-capable in the SRS must read and write the local IndexedDB first and sync later via the outbox. Never block a teacher/clerk workflow on the network. Always show honest sync state.”
2. “Configurable, not hard-coded: anything a school official could ask "can we change that?" lives in Settings (DB), is editable in the UI, and has sensible Uganda defaults seeded.”
3. “Money and marks are sacred: financial ledger is append-only (corrections are reversing entries); approved/locked marks cannot be edited without an audited unlock; receipt numbers are collision-free offline (device code + sequence).”
