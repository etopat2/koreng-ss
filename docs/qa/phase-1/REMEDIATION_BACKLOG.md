# Phase 1 remediation backlog (from the gap audit, Dec 2026)

Status key: `[ ]` open · `[~]` partial · `[x]` done · `[D]` deferred with reason (must name the phase/prompt). Codex updates this file at the end of every remediation prompt and keeps `docs/qa/phase-1/REMEDIATION_LOG.md` as a chronological log. The original audit text should be saved as `docs/qa/phase-1/GAP_AUDIT.md` (owner pastes it once).

**Scope decisions (apply to all items):** (1) Items that need Students, Fees/Ledger or Allocation tables belong to Phase 2/3; build their *foundations and extension points now* and mark the remainder `[D] -> prompt id`. (2) SMS is built fully now (it needs no school domain tables). SchoolPay is built now only up to settings, gateway, simulator and a provider-transactions staging table; ledger posting and reconciliation against manual entries finish in prompt 2.05 because they need payments and the ledger. (3) Every UI touched is redesigned to Design System v2.

## UX / design (new, owner request)
- [~] U-01 Adopt `DESIGN_SYSTEM_V2_MODERN.md`: tokens, theme preferences, motion foundation and expanded components are in place; several legacy settings/editor screens still miss the v2 polish and scorecard bar (1.14 follow-up)
- [~] U-02 Portal shell redesign: glass navigation, local command palette, keyboard help and Today dashboard are in place; role-based speed dial, root-page palette, context/help content and first-run tour remain (1.14 follow-up)
- [~] U-03 Public website redesign: responsive hero, timeline, gallery lightbox, section cards and page transitions are present; real school photos and several polish items remain (1.15 follow-up)
- [~] U-04 Design QA: before/after capture matrix and honest scorecard are present; several after screens remain below 4/5 and need fixes before closure (1.14 follow-up; recheck in 1.19)

## Addendum decisions
- [~] A-01 SchoolPay foundation: settings group, UI page, gateway interface + hash/fixtures, simulator, provider_transactions staging, guarded live switch (1.17); reconciliation/ledger -> 2.05; school's assigned code/credentials and live pull access need owner/provider verification
- [~] A-02 SMS complete: Africa's Talking adapter, simulation outbox, delivery webhook, test send, readiness, admin password re-entry, quiet hours, templates/triggers (1.17); recipient/audience builder, automatic event dispatch, retry worker and provider callback contract remain
- [ ] A-03 Boarding: keep switch; domain `[D] -> 2.07`; verify server-side gating (1.16)
- [~] A-04 Class T-shirt colours: create `school_classes` (level+stream+year), class colour assignment + duplicate warning + colour chart (1.16)
- [~] A-05 Configured-domain canonical/meta, sitemap and structured data are implemented; domain ownership, deployed crawler output and production origin remain unverified (1.19)

## Settings (FR-SET)
- [~] SET-01 Setup wizard fully guided and validated; fees step links to 2.03 with clear "later" state (1.16)
- [~] SET-02 Branding media: crop/zoom upload, processed WebP variants, selected public logos, private signatures/stamps; generated light/dark, favicon/PWA and social variants remain (1.16)
- [~] SET-03 Profile fields and school-confirmation checklist exist; official contacts, registered domain, map pin and statements still require leadership verification (1.16, 1.19)
- [~] SET-04 Calendar: holidays, exam windows, results-release dates, events feeding website/ICS (1.16)
- [~] SET-05 Academic structure: subject papers, pass marks, class records, class colours; teacher assignments `[D] -> 3.01` (1.16)
- [~] SET-06 Assessment types, weightings, competency scales, aggregation config data model + UI (engine `[D] -> 3.03`) (1.16)
- [D] SET-07 Fees configuration `[D] -> 2.03`; wizard placeholder replaced by a real "set up in Phase 2" card (1.16)
- [~] SET-08 Document templates: visual editor with placeholders, preview, versions (1.16)
- [~] SET-09 Message templates and per-event triggers (1.17); editable templates/event switches are present, but later-module event dispatch and bulk audience builder remain
- [~] SET-10 Permission registry now lists planned modules and has a leadership review checklist; role-specific enforcement/feature gating still needs acceptance (1.18)
- [~] SET-11 Workflow settings: approval chains, application form fields, interview rubrics (data + UI) (1.16)
- [ ] SET-12 Feature toggles verified server-side (API 404/403 + menus hidden) with tests (1.16)
- [~] SET-13 Label dictionary and localisation workflow (1.16)
- [~] SET-14 Settings import/export, per-section and full reset with confirmation (1.16)
- [~] SET-15 Audit history with "restore this value" (1.16)

## Public website and CMS (FR-WEB)
- [~] WEB-01 Public pages now use CMS and calendar data where available, with editor-only school-confirmation flags; missing verified content and imagery remain (1.15 follow-up)
- [~] WEB-02 Website settings have a mobile-capable console, but mobile CMS usability acceptance is incomplete (1.15 follow-up)
- [x] WEB-03 Academic and CMS events are merged, ordered by featured/date, shown on the site, and exposed as ICS; focused feature tests pass (1.15)
- [~] WEB-04 Private uploads are re-encoded with WebP/AVIF variants and LQIP, and public consent is checked; no public-disk pipeline/srcset integration or production encoder audit is complete (1.15 follow-up)
- [~] WEB-05 Homepage text, visibility, and counts are editable; section reordering and a complete live preview are not implemented (1.15 follow-up)
- [~] WEB-06 Public media is consent-gated and private download links are signed; end-to-end CMS download workflows and expiry coverage remain (1.15 follow-up)
- [~] WEB-07 Partner records display from CMS; owner confirmation and full logo picker workflow remain (1.15 follow-up)
- [~] WEB-08 Pledge submission and admin CSV follow-up are present; impact-report generation/download and payment handling remain (1.15 follow-up)
- [~] WEB-09 Configured-domain canonical/meta, social cards, sitemap and School/JobPosting/Event JSON-LD are present; deployed-domain and crawler validation remain for 1.19
- [~] WEB-10 Prior homepage Lighthouse JSON exists; this run did not establish fresh reports for all four routes or portal home under throttled mobile (1.19; rerun on production-like host)
- [~] WEB-11 Enquiry inbox, status/assignee/notes, reply links and newsletter double opt-in are present; enabled-SMS alerts and outbound delivery verification remain (1.15 follow-up)
- [ ] WEB-12 Alumni `[D] -> 5.03`
- [~] WEB-13 Editable cookie text and recorded consent choices are present; retention automation and owner approval remain for 1.19

## Identity (FR-IAM)
- [ ] IAM-01 SMS OTP login/PIN recovery via SMS gateway (simulation outbox in dev) (1.18)
- [~] IAM-02 Tenant-scoped class/subject assignment tables and teacher DataScope filters with focused tests; sync consumers and full allocation UI remain -> 3.01 (1.18)
- [ ] IAM-03 Bulk user creation: credential delivery by SMS (guarded) and first-login flow verified (1.18)
- [~] IAM-04 Tenant-scoped verified guardian-link model and policy foundation; student linkage UI and Phase 2 student relation remain -> 2.01 (1.18)
- [~] IAM-05 Revocation now attempts a final sync and offers an acknowledged local wipe; SMS reset, real mail delivery verification, and revocation E2E remain (1.18)
- [ ] IAM-06 Temporary delegated roles with expiry (1.18)
- [~] IAM-07 Generic observer logs configured syncable-model changes with sensitive-field redaction; approvals, exports, and audit UI filters/restoration remain (1.18)

## Offline / PWA (OFF)
- [~] OFF-01/02 Handwritten `public/portal-sw.js` removed; Vite Workbox is the sole worker. Production E2E verifies precache install, portal unlock and visited public-home reload offline. Update activation/prompt and real-device install flows remain open (1.18)
- [ ] OFF-04/06 E2E: two-device conflict, long-queue recovery, interrupted sync (1.18)
- [~] OFF-05 Sync Centre shows local upload budget and Wi-Fi/one-time mobile overrides; full badge/device health behavior still needs phone acceptance (1.18)
- [ ] OFF-09 Chunked, resumable uploads integrated with CMS media (1.18)
- [ ] OFF-10 Public pages offline after install (1.18)
- [~] OFF-11 Network Information/saveData checks, per-session transfer budget and one-time override implemented; session-only accounting and actual-device validation remain (1.18)
- [~] OFF-14 Device revocation prompts for a final sync attempt and explicit wipe; sensitive IndexedDB collection registry and PIN key rotation are not implemented (1.18)
- [ ] OFF-15 Graceful fallback messages for live-only features (1.18)
- [~] OFF-16 Device inventory now receives version, storage, pending-change/upload and sync-time reports, with admin recovery guidance in Settings > Users. Alerts, device history and full visual acceptance remain (1.18)
- [D] OFF-03/07/08/12/13 -> Phases 2-5 per roadmap

## Non-functional and operations
- [~] N-01 Axe coverage exists for 19 public routes, login and Sync Centre; it is not a full light/dark × 360/1280 route matrix, keyboard walkthrough, token-pair contrast audit or 44 px target audit (1.19 follow-up)
- [~] N-02 Upload MIME/extension and size validation, image re-encoding and baseline headers exist; production HTTP runbook added. CSP still permits unsafe-inline, ClamAV hook, secrets scan and OWASP review are outstanding (1.19 follow-up)
- [~] N-03 Public consent choices are recorded; retention automation and user/enquiry data export/correction tools are not implemented; final privacy/cookie wording awaits owner approval (1.19 follow-up)
- [~] N-04 Daily local backup is scheduled; off-site copy is documented as host procedure. Full export, isolated MySQL restore-test command and witnessed MySQL rehearsal remain (1.19 follow-up)
- [~] N-05 Public health endpoint exists; optional error tracking, sync/queue/backup alert delivery to administrators and operational monitoring remain (1.19 follow-up)
- [~] N-06 Three-staff timed task and tap-count observer sheet added; no staff sessions have been run (1.19 owner session)
- [~] N-07 Release documentation and remediation commits exist; required full suites, clean release state and owner-applied tag remain (1.19 follow-up)
- [~] N-08 Leadership content verification checklist exists; facts, policies, contacts, roles, grading defaults and privacy still need signatures (1.19 owner review)

Prompt 1.16 implementation status on 2026-12-14: [~] SET-01..06, SET-08, SET-11, SET-13..15 and A-04 have implementation foundations but still need the remaining items and/or the 4/5 visual acceptance bar. SET-02 now has crop/zoom upload, processed WebP variants, and public/private asset routes; generated light/dark, favicon/PWA and social variants remain. SET-07 is deferred to Phase 2.03 as required. SET-12 module-wide server-side feature gating remains open. A mobile CMS E2E path covers local scheduled save and mocked revision restore; live publish/restore integration and the 4/5 UI bar remain open. See the Prompt 1.16 entry in REMEDIATION_LOG.md for evidence and limits.

Prompt 1.17 implementation status on 2026-12-14: [~] A-01, A-02 and SET-09 have tested foundations. SMS configuration, guarded test/live endpoints, a simulation outbox, encrypted offline requests and delivery-report idempotency are implemented; bulk audience selection, automated later-module triggers, a background retry worker and provider callback contract verification remain. SchoolPay range pulls, fixture parsing, simulator staging and a read-only transaction list are implemented; live credentials/account access and fee-ledger reconciliation remain (reconciliation -> 2.05). Integration screens have before/after captures; see the Prompt 1.17 scorecard and log. Do not enable production sending or sync until the school has confirmed provider account settings and contact details.
