# Phase 1 remediation log

## Prompt 1.14 — Design System v2 and portal shell (2026-12-14)

Status: **partial; follow-up required**. This continuation resumed the approved work on `feat/1.14-design-v2-and-portal-shell`.

- Captured the v2 after matrix at 360, 768 and 1280 px for light and dark preferences (66 images across 11 screens). The capture flow now checks the destination heading before saving a page image.
- Added theme-aware dark/high-contrast styling for settings screens and shared workspace editors/sync panels. Fixed calendar cache writes to store a plain JSON copy rather than a reactive proxy, which raised an IndexedDB `DataCloneError`.
- Added an offline command palette, keyboard help drawer and mobile pill navigation to the portal workspace; expanded the Home page into a Today dashboard with cached announcements, calendar term progress, sync status and role-visible shortcuts.
- Added `npm run size`, which measures the static import graph from the app entry against the 180 KB gzip portal budget. Current measured graph: 94.04 KB gzip.
- Focused E2E coverage verifies palette search/navigation and keyboard help. Final validation results are appended below; the remaining scorecard gaps keep this work package partial.

The scorecard currently rates Settings overview, brand, calendar, Style guide and public home below 4/5 in at least one dimension. Missing requirements include the full settings/editor redesign, a role-based speed dial and first-run tour/help content, complete context drawer support, charts in Sync Centre and the scorecard quality threshold. U-01, U-02 and U-04 therefore remain partial rather than being closed.

### Final continuation verification (2026-12-14)

- Confirmed Herd PHP 8.5.13. `composer check` passed (72 tests, 484 assertions; Larastan and Pint passed).
- `npm run typecheck`, `npm run test` (34 tests), and `npm run build` passed. `npm run size` measured 94.04 KB gzip against the 180 KB budget. Vite still reports the known ineffective dynamic import warning for `core/sync/crypto.ts`.
- `npm run e2e` passed: 24 tests passed and two duplicate screenshot-matrix entries were skipped. The matrix runs once through `npm run shots` (66 baseline images); `npm run shots:after` also passed (66 images). The committed before-image baseline was restored after capture.
- The after review still has sub-4 scores for several screens. U-01, U-02 and U-04 stay partial. Remaining work includes the settings/editor polish, Sync Centre charts, full tour/help content and role speed-dial, context drawer completion, and raising all scorecard dimensions to 4 or better.

## Prompt 1.15 — Immersive public website, media pipeline and public forms (2026-12-14)

Status: **partial; follow-up required** on `feat/1.15-public-site-redesign-media-forms`.

- Refreshed the public header, theme controls, mobile Apply bar, hero/story/value/news/gallery/partner/CTA sections, public form styles, and page transitions. Added small-screen fixes for the consent panel and hid the sticky Apply bar on Contact and Support forms.
- Added editable homepage copy, image reference, section visibility, and card-count settings, plus editor-only school-confirmation flags in seeded page blocks. Homepage sections cannot yet be reordered and the preview does not cover every setting.
- Merged academic calendar and CMS event data for public event listings and the homepage. Added category/featured metadata and an ICS feed.
- Re-encodes uploads and builds WebP/AVIF variants with LQIP using GD when available or FFmpeg fallback. Public media requires approval/consent; private files remain private and private downloads use expiring signed links. Added a daily orphan cleanup command.
- Added enquiry and pledge forms with honeypots/rate limits, recorded consent choices, newsletter double opt-in/unsubscribe, a school-scoped Website Inbox, reply links, and support follow-up CSV export.
- Added canonical/meta/social tags, configured-domain URLs, sitemap entries, and School/JobPosting/Event structured data. Added the public content approval checklist and recorded open assumptions.
- Captured 102 after screenshots (17 screens × 3 widths × 2 themes). The 1.14 baseline already contains public-home before images; additional 1.15 before captures were not made before edits in this continued work session, so no new before state is claimed. Every public page remains below 4/5; missing approved school photos and unfinished support/section editing keep this prompt partial.

Verification: Herd PHP 8.5.13; `php artisan migrate --force` applied the new migration; `composer check` passed (77 PHP tests, 527 assertions, Pint and Larastan); `npm run typecheck` passed; `npm run test` passed (34 tests); `npm run build` passed; `npm run e2e` passed (24 passed, 2 baseline screenshot cases skipped); `npm run shots:after` passed (102 captures). Build still reports the known ineffective dynamic import warning for `core/sync/crypto.ts`.

Still open: WEB-01/02/04/05/06/07/08/09/11/13 and U-03 remain partial. Supply approved photos/content; finish mobile CMS acceptance, section reordering/live preview, signed-download CMS UX, impact reports, outbound delivery/SMS, privacy retention, and deployed-domain SEO/Lighthouse checks in follow-up prompts 1.16/1.17/1.19 as appropriate. WEB-03 is closed with focused tests.

## Prompt 1.16 � Settings, calendar, academic structure, templates and CMS completion (2026-12-14)

Status: **partial; follow-up required** on `feat/1.16-settings-and-cms-completion`.

- Added tenant-scoped `school_classes` and `subject_papers` records, class/level/year/stream links, nullable class teacher, pass-mark bounds, strict duplicate-colour setting and duplicate warning. Added class and subject-paper controls and printable class colour view.
- Added school confirmation reminders and made the fees setup step state clearly that fees are set up in Phase 2, linking to a roadmap card for prompt 2.03.
- Added settings export (excluding secrets), import dry-run diff and apply, typed per-section/full reset, and safe restore for non-sensitive scalar setting values from the audit history.
- Added assessment configuration and workflow settings storage, and a document-template editor with field placeholders, sample preview, A4/A5/80 mm print preview, and version restore. Template rendering consumers remain scheduled for later phases.
- Extended the A-Level API test to verify combinations and S5 activation return 404/validation while disabled and become available when the switch is enabled. Boarding and other not-yet-built feature endpoints remain absent; full module-wide feature-gate acceptance is still open.
- Expanded the after screenshot matrix to 132 PNGs (22 screens � 3 viewport widths � 2 themes), including settings structure/classes, assessment, templates and audit. The 360 px template editor is readable and stacks correctly. Settings navigation remains dense; assessment/workflow configuration is still mostly JSON editing; settings overview/brand/calendar and the new screens do not yet meet the 4/5 scorecard bar.
- Added settings-admin image uploads with center crop/zoom, re-encoded WebP/AVIF variants, and separate access paths: selected crest/horizontal/mark images are public, while signatures and stamps require authenticated settings permission. Updated orphan cleanup to retain assets referenced by brand settings. Generated light/dark plates, favicon/PWA icons and social cards remain open.
- Added a mobile CMS E2E path for scheduled-page local save, section content, revision listing and restore feedback. The CMS revision endpoints are mocked in this browser test; live publish/restore integration and wider mobile editor acceptance remain open.
- The full module feature-gating audit, complete guided setup validation, and applying editable labels throughout UI/public copy remain open.

Verification: Herd PHP 8.5.13; `composer check` passed (85 tests, 583 assertions; Pint and Larastan passed); focused Settings/Academic Pest tests passed (21 tests, 109 assertions); Vitest passed (34 tests); `npm run typecheck` and `npm run build` passed; `npm run shots:after` passed with 132 screenshots. The final `npm run e2e` passed with 26 tests and 2 configured screenshot-matrix skips. The screenshot-matrix test runs through `npm run shots`/`npm run shots:after`; those 2 skips are expected in the ordinary E2E run.

Remaining IDs: SET-01/02/03/04/05/06/08/11/12/13/14/15 and A-03/A-04 are not fully closed; SET-07 is deferred to 2.03. The visual quality scorecard is below 4 on Settings overview, brand and calendar, so no touched settings screen is claimed to meet the prompt's acceptance threshold.

## Prompt 1.17 — Integrations: SMS and SchoolPay foundation (2026-12-14)

Status: **partial; follow-up required** on `feat/1.17-integrations-sms-and-schoolpay-foundation`.

- Verified the gaps against the current implementation before adding the foundation: the prior SMS settings only wrote settings and local simulation metadata, and there was no provider adapter, tenant outbox, SchoolPay integration UI, staging table or guarded live switch.
- Added encrypted, write-only integration credentials, provider readiness state, explicit provider test actions, admin password re-entry, typed live confirmation, audit entries without secret values, and server-side guards against turning live mode on through generic settings updates/import.
- Added SMS gateway contract, simulation mode, Africa's Talking REST adapter, Uganda phone/quiet-hour/opt-out/daily-cap checks, GSM/Unicode segment estimates, tenant SMS outbox and retry endpoint, delivery-report secret check and idempotency, test-to-saved-admin-number action, templates/event switches, balance endpoint and encrypted IndexedDB offline queue.
- Added SchoolPay pull gateway for the documented range endpoint and hash, simulator, provider transaction staging, duplicate receipt protection, read-only transaction list and `schoolpay:sync --simulate`. Live-off command execution is a logged no-op. Ledger posting and reconciliation remain in Phase 2 prompt 2.05.
- Captured the old SMS screen before changes at 360/768/1280 px in light/dark and the new SMS and SchoolPay routes after changes (18 images total). SchoolPay had no existing screen for a comparable before capture. The SMS page scores 3.3/5 due to long mobile height; SchoolPay scores 3.8/5. Both remain below the acceptance target.
- Added 8 Pest safety/contract tests (50 assertions) and one Playwright flow for live-off SMS simulation. Fixed a template-placeholder Vue parser issue found by the production build and corrected the Playwright mock/session flow.
- Added the SchoolPay API documentation link and recorded provider/account/callback assumptions. Backlog items A-01, A-02 and SET-09 remain partial because operational bulk audiences, automatic event dispatch, a background retry worker, provider contract verification and live account confirmation are outstanding.

Verification so far: Herd PHP 8.5.13; focused `IntegrationsTest` passed (8 tests, 50 assertions); `npm run typecheck` passed; `npm run test` passed (34 tests); `npm run build` passed after fixing the template placeholder parser error; focused Playwright integration flow passed. `composer check` first identified Pint formatting in new PHP files; Pint fixes have been applied and the full check is being rerun. Final full E2E and screenshot-matrix results will be appended after validation.
### Prompt 1.17 final verification addendum (2026-12-14)

The final run passed `composer check` (93 PHP tests, 633 assertions, Pint and Larastan), `npm run typecheck`, `npm run test` (34 tests), `npm run build`, `npm run size` (94.53 KB gzip against 180 KB), and full `npm run e2e` (28 passed, 2 configured screenshot-matrix skips). Focused `npm run shots` passed for the legacy SMS before capture after temporarily building its old route; `npm run shots:after` passed for each new SMS, SchoolPay and Integrations hub capture. The first focused `npm run shots` attempt was against the compiled redirect and failed; the subsequent rebuilt baseline run passed. Existing full screenshot matrices were preserved. Vite still reports the ineffective dynamic import warning for `core/sync/crypto.ts`.
## Prompt 1.18 — Identity scopes, audit and offline/PWA hardening (2026-12-15)

Status: **partial; follow-up required**. Verified the extension points and gaps against the existing identity, sync, upload, auth and PWA code before changes.

- Added tenant-scoped `class_teachers`, `subject_teachers`, and `guardian_links` tables, models and factories. `DataScope` now limits teachers to assigned class IDs and guardians to verified linked student IDs. Focused tests cover those boundaries. The student model/link foreign key, allocation UI, and plugging these scopes into every Phase 2 policy/sync handler remain future integration work.
- Added all planned permission-registry module areas and a school leadership review checklist. This produces a reviewable registry; it does not grant or validate the owner’s actual role matrix decisions.
- Removed the unused handwritten `public/portal-sw.js` implementation and documented Vite PWA/Workbox as the single service-worker source. Production build generated `public/build/sw.js` and a 60-entry precache. Runtime navigation fallback, update prompt, offline public-page and install flows still need dedicated browser acceptance.
- Device revocation now tries a final sync, clears authentication, and leaves local school data behind an explicit wipe confirmation. Added per-session upload accounting, a 5 MiB transfer budget, Network Information/saveData checks and one-time mobile override in Sync Centre. These remain browser-session approximations; low-storage recovery and device-specific network behavior need real-device verification.
- Added a generic audit observer for configured syncable models, with changed-field metadata and redaction for sensitive-name fields; audit UI filtering now includes sync and identity events. Approval and export coverage and safe restore flows are not complete.
- Added the real-device checklist. No screenshots/scorecard are claimed as passing the 4/5 bar until the after screenshot run and visual review complete.
- Not implemented in this slice: SMS OTP and guarded credential delivery; delegated/acting role records, expiry scheduler and UI; PIN key rotation and sensitive collection encryption wiring; resumable chunked upload; full admin device inventory/recovery screen; broad two-device, 500-mutation, update, low-storage and upload-resume Playwright suite; email delivery checklist.

Verification so far: Herd PHP 8.5.13 confirmed; focused `DataScopeTest` passed (2 tests, 5 assertions); `npm run test` passed (36 tests); `npm run typecheck` passed; `npm run build` passed and generated the Workbox worker. `composer check` initially found missing `HasFactory` generic annotations; these were corrected and the complete check is rerunning. Screenshot capture is in progress. Prompt IDs stay partial where implementation or acceptance evidence remains incomplete.

### Prompt 1.18 visual and verification addendum

`npm run shots:after` passed and refreshed the 150-image after matrix (25 screens × three widths × two colour preferences). The changed Sync Centre has before/after captures. At 360 px, the upload budget copy is readable, but the floating bottom navigation overlaps the lower panel and the shell logo is still broken; Sync Centre remains below 4/5 (weakest touched screen). No new identity or acting-role screen is claimed. The logged matrix is evidence of capture only, not full visual acceptance.

PHP verification completed: `composer check` passed with PHP 8.5.13, Pint, Larastan and 95 Pest tests (638 assertions). The earlier 300-second timeout occurred while screenshot capture was running concurrently; rerunning with `COMPOSER_PROCESS_TIMEOUT=900` completed successfully. Playwright E2E is currently running (30 tests).

### Prompt 1.18 final verification addendum (2026-12-15)

The Workbox installation issue found by Playwright was fixed. `/sw.js` serves only the generated Vite worker, `/workbox-{hash}.js` serves its generated runtime, the generated manifest/fonts are reachable at their precache URLs, and the stateless portal shell is cacheable. The worker has no default SPA `index.html` fallback; its configured navigation handlers cache visited portal/public pages and show `offline.html` when a route has no cached response. Playwright verifies active worker registration, cached public home reload offline, portal PIN unlock offline, and the existing two-device offline-sync flow.

Final verification: PHP 8.5.13; `composer check` passed (Pint, Larastan, 95 Pest tests, 638 assertions); `npm run typecheck` passed; `npm run test` passed (37 tests); `npm run build` passed (60 precache entries); `npm run e2e` passed (28 passed, 2 configured screenshot-matrix skips); `npm run shots:after` passed (150 captures). E2E does not cover update prompt install/activation, low-storage, 500-mutation recovery, interrupted chunk-upload resume, or revocation wipe. Those acceptance items remain partial/open.

Final full-suite result: `npm run e2e` passed 28 tests with the two configured screenshot-matrix skips. `npm run lint` still fails on existing repository-wide lint debt (130 errors/1,685 warnings, including pre-existing `Styleguide.vue` globals and Node script globals); a focused ESLint run on the new TypeScript tests/helpers passed with zero warnings. The attempted full lint autofix was interrupted before it changed unrelated files; working-tree review confirmed no collateral edits.

### Prompt 1.18 device health follow-up (2026-12-15)

Added a device health report endpoint and admin inventory details for app version, last sync/report, browser storage usage/quota, queued changes and uploads. The sync engine reports telemetry opportunistically and does not block syncing when reporting fails. OFF-16 remains partial: there are no alert history/actions or owner/device drill-down, and the Users and devices screen scores 2.8/5 at 360 px due to its dense legacy account form. Before/after captures are in `shots/before/` and `shots/after/` for the six viewport/theme combinations. Focused screenshot runs passed after correcting the roles API fixture shape. Device report feature tests and the complete E2E suite were rerun for this follow-up; visual quality remains below the prompt threshold.

## Prompt 1.19 - NFR closure and re-audit (2026-12-15)

Status: **partial; release gate not met** on `feat/1.19-nfr-closure-reaudit-and-release`.

- Verified the working tree was clean at start. Added the missing daily `kss:backup` schedule at 02:30 and extended `BACKUP_RESTORE.md` with off-site copy setup and a witnessed, isolated MySQL rehearsal. The existing SQLite backup/restore feature test passed (2 tests, 6 assertions); `php artisan schedule:list` showed the daily event.
- Added `PRODUCTION_HTTP.md` with HTTPS, trusted proxy, same-origin CORS and CSP deployment checks, and `USABILITY_SCRIPT.md` for the five timed/tap-count tasks with three staff.
- Re-audited current artifacts: axe evidence covers 19 public routes plus portal login and Sync Centre, but not all portal routes in both themes and both requested widths. The old homepage Lighthouse report is the only available report. Consent recording, public health endpoint, upload format/size checks, image processing and baseline security headers exist. Retention, subject access/correction tools, full export, separate-MySQL restore-test command, malware hook, strict nonce CSP, OWASP report, optional error tracking and administrator alert delivery remain absent.
- Updated backlog, coverage and changelog to describe partial status. `CONTENT_VERIFICATION.md` already contains the requested leadership checklist; its signatures remain pending. Configured-domain SEO exists, but no deployed crawler/domain verification was performed.
- Verification: focused backup tests passed; `composer audit` found no advisories (Composer warned that the local Composer version is outdated). `npm run typecheck` exited successfully. `npm run build` emitted successful Vite build output with the known ineffective dynamic-import warnings, but the process did not return promptly in this session. `composer check` and `npm run test` produced no completion output and were stopped after stalling. `npm audit --omit=dev` reported four moderate transitive advisories in `glob`/`minimatch` via `workbox-build`/`vite-plugin-pwa`; the suggested automatic fix is a breaking PWA downgrade and was not applied. E2E and screenshot matrix were not run.
- No Lighthouse matrix, MySQL restore rehearsal, staff sessions, owner approvals, production HTTP review or complete UI scorecard was claimed. N-01..N-08, WEB-10, SET-03 verification, A-05 and WEB-09/13 remain partial pending those actions and the code gaps listed in the backlog. Do not tag v0.1.1 from this state.

Prompt 1.19 verification update: the initial backup test count above was before adding the schedule assertion. The final focused run passed 3 tests and 8 assertions. A standalone `npm run build` subsequently completed and produced `public/build/sw.js` and Workbox output; it took about 22 seconds in the PWA closeBundle hook. The first full E2E run finished with 26 passed, 2 failed and 2 skipped. Both failures were the desktop/mobile portal PIN offline test waiting 20 seconds for an active `/sw.js` registration before the full standalone build completed. Retest that flow against the completed build before release.

Final full E2E rerun after the successful PWA build: 24 passed, 4 failed, 2 skipped. Desktop-only failures were: Sync Centre axe exceeded the 30-second test timeout; integration SMS heading, narrow public Contact heading, and offline second-device Sync Centre heading did not become visible within 5 seconds. The corresponding mobile cases passed. Portal offline login/unlock passed on desktop and mobile, and both axe public-route scans plus portal login passed. This run was highly loaded (6.3 minutes); investigate the desktop navigation/test timing failures and rerun E2E with an adequately provisioned runner before release. `npm run shots` was not run so the committed before-image baseline is preserved; no interface files were changed in this prompt.
