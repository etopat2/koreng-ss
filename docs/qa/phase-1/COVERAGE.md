# Phase 1 requirements coverage

Status reflects code/document checks through 15 December 2026. “Done” means the Phase 1 foundation is present and exercised locally; it does not mean the school has accepted the workflow in a live pilot. Prompt 1.19 did not close the NFR set: see `REMEDIATION_BACKLOG.md` and the latest `REMEDIATION_LOG.md` entry for concrete limits. No separate `GAP_AUDIT.md` was present during this review.

## Settings (FR-SET)

| ID | Status | Evidence / remaining work |
|---|---|---|
| FR-SET-01 | partial | `/portal/setup` saves wizard progress. Fees are a placeholder; the school must finish and verify the real setup. |
| FR-SET-02 | partial | Brand editor, colour contrast preview and theme endpoint exist. Logo crop/upload variants and favicon/app icon upload are still URL-based. |
| FR-SET-03 | partial | School profile fields and settings API exist; confirm official contacts, domain, map pin and statements. |
| FR-SET-04 | partial | Years, terms and events can be edited. Holidays, exam windows and results-release dates are not a complete calendar workflow. |
| FR-SET-05 | partial | S1–S6, streams, subjects, houses and combinations are seeded and editable. Subject papers, pass marks and teacher assignment are deferred. |
| FR-SET-06 | partial | G1–G3 and R1–R4 are seeded, selectable and copy-on-edit. Assessment types, weightings and grading engine belong to Phase 3. |
| FR-SET-07 | deferred | Fee configuration and ledger are Phase 2. |
| FR-SET-08 | deferred | Document-template editor is not implemented. |
| FR-SET-09 | deferred | Configurable message templates and triggers are not implemented. |
| FR-SET-10 | partial | Roles and permission matrix API/UI support custom roles and audit; confirm role assignments with leadership. |
| FR-SET-11 | deferred | Configurable workflow, application form and interview rubric editor are not implemented. |
| FR-SET-12 | partial | Feature switches exist and hide implemented destinations. Verify each future module gate when that module is delivered. |
| FR-SET-13 | partial | English and UGX/date defaults exist; editable label dictionary and additional languages are deferred. |
| FR-SET-14 | deferred | Settings import/export and per-group reset are not complete. |
| FR-SET-15 | partial | Setting changes are activity logged and visible to authorised users. Reversing a historical setting value is not available in all groups. |

## Public website and CMS (FR-WEB)

| ID | Status | Evidence / remaining work |
|---|---|---|
| FR-WEB-01 | partial | Requested public routes and starter pages are present. Some content is explicitly pending school confirmation; search and vacancy applications are later work. |
| FR-WEB-02 | partial | CMS block editor, preview, scheduling and revisions exist. Mobile usability and restore/scheduling need school staff acceptance. |
| FR-WEB-03 | partial | News, notices and events are present; category and featured workflows need broader validation. |
| FR-WEB-04 | partial | Albums, captions, order and consent flags exist. On-device compression and public media publishing are incomplete. |
| FR-WEB-05 | partial | Homepage uses the branded sections and content teasers. Reordering/toggling all sections is not complete. |
| FR-WEB-06 | partial | Public vacancy/news/download/results shells exist. Online admissions, applications, live results and public download delivery are deferred. |
| FR-WEB-07 | partial | Partners page and documented starter content exist; confirm partner names, stories and logos. |
| FR-WEB-08 | partial | Support page exists; donation, pledge and impact reporting workflows are not implemented. |
| FR-WEB-09 | partial | Titles, descriptions, canonical URLs, sitemap and structured data exist. Verify deployed-domain Open Graph image and all content variants. |
| FR-WEB-10 | partial | Responsive images, lazy loading and public caching foundations exist. No current four-page Lighthouse run proves the target on a real low-end phone. |
| FR-WEB-11 | partial | Contact/enquiry form stores enquiries and is rate-limited. Newsletter, SMS notification and secretary inbox workflow are incomplete. |
| FR-WEB-12 | deferred | Alumni directory and testimonial moderation are later scope. |
| FR-WEB-13 | partial | Privacy page and cookie notice are present; confirm final privacy text, consent behavior and retention with the school. |

## Identity and access (FR-IAM)

| ID | Status | Evidence / remaining work |
|---|---|---|
| FR-IAM-01 | partial | Username/phone password login, device token and PIN lock exist. SMS one-time PIN is not connected. |
| FR-IAM-02 | partial | Server permissions and school-level scope are enforced. Teacher-class and parent-child relationships await their domain tables. |
| FR-IAM-03 | partial | Spreadsheet preview/import and credential slips exist; SMS delivery is not connected. |
| FR-IAM-04 | deferred | Guardian/learner linking is later scope. |
| FR-IAM-05 | partial | Email reset, rate limits, admin reset and device revoke exist; verify delivery and recovery with real school email. |
| FR-IAM-06 | deferred | Expiring delegated/acting roles are not implemented. |
| FR-IAM-07 | partial | Login, settings and CMS activity trails exist; full exports, approvals and future module events need coverage. |

## Offline requirements (OFF)

| ID | Status | Evidence / remaining work |
|---|---|---|
| OFF-01 | partial | Manifest, installable shell and service worker exist. Validate install on a real Android device and first-visit cache behavior. |
| OFF-02 | partial | Shell assets are precached and update prompt exists. Update behavior during an active edit needs device verification. |
| OFF-03 | partial | Local outbox supports news and notices. Attendance, marks, students, admissions, receipts and learning materials are Phase 2–4. |
| OFF-04 | partial | Automatic/manual sync and resume foundations exist. Real intermittent-network and long-queue testing remains. |
| OFF-05 | partial | Sync badge reports online/offline/pending state. Verify all four states and last-sync display on phone. |
| OFF-06 | partial | Field merge/conflict inbox foundations exist. High-risk marks, receipts and student identity are not in Phase 1 modules. |
| OFF-07 | deferred | Receipts and report cards are not implemented in Phase 1. |
| OFF-08 | deferred | Class/material pre-download belongs with academic and learning modules. |
| OFF-09 | partial | Upload queue and image compression skeleton exist. Resumable chunks and full media delivery are not implemented. |
| OFF-10 | partial | Public page caching is configured for visited pages and vacancies. Test offline reload on installed mobile browser. |
| OFF-11 | partial | Data saver/metered upload pause exists. Full bandwidth budget and default behavior on carrier networks need measurement. |
| OFF-12 | deferred | Parent SMS alerts depend on communication and fee/results modules. |
| OFF-13 | deferred | Optional school-LAN relay is architecturally reserved; no LAN server is delivered. |
| OFF-14 | partial | Token snapshot is PIN-protected and encrypted; local content and wipe-after-revoke policy need complete implementation and device tests. |
| OFF-15 | partial | Offline messages and queued work exist for CMS. Payment and SMS live actions are not part of Phase 1. |
| OFF-16 | partial | Sync centre and health endpoint exist. Admin real-device inventory, storage pressure and guided recovery require pilot verification. |

## NFR samples

| ID | Status | Evidence / remaining work |
|---|---|---|
| NFR-PERF-01 | partial | `lighthouse-public.json` is a prior homepage-only run; no current four-route throttled report set or portal home report was produced in this review. |
| NFR-PERF-02 | partial | IndexedDB-based local lists exist for CMS; benchmark 2,000 records and 80-learner marks grid after that module exists. |
| NFR-PERF-03 | deferred | Typical 100–500 record school-day sync is not measurable until those domain modules exist. |
| NFR-PERF-04 | deferred | Term-wide data budget needs real device/network measurement. |
| NFR-PERF-05 | deferred | Report generation belongs to reporting phase. |
| NFR-ACC-01 | partial | Existing axe artifact covers 19 public routes, portal login and Sync Centre, but not the requested light/dark × 360/1280 matrix or all portal routes. Keyboard, token contrast and 44 px target audits remain. |
| NFR-ACC-02 | partial | Large text and reduced-motion styling are present in part; verify with assistive technology on supported phones. |
| NFR-SEC-01 | partial | Password hashing, throttles and lockouts exist; `docs/runbooks/PRODUCTION_HTTP.md` documents HTTPS/proxy/CORS/CSP review. CSP still allows inline scripts/styles; production configuration is unverified. |
| NFR-SEC-02 | partial | API uses Sanctum and per-action permission checks. Class/child row scopes are not yet possible. |
| NFR-SEC-03 | partial | Device PIN lock and server revoke exist; real-device encrypted storage and next-sync wipe need confirmation. |
| NFR-SEC-04 | partial | Request validation, output escaping, upload MIME/extension/size checks, image re-encoding and baseline response headers exist; optional malware scanning, secrets scan and full OWASP review remain. |
| NFR-SEC-05 | partial | Activity log and authorised read API exist; alerts and all later module events remain. |
| NFR-SEC-06 | deferred | Second factor is not connected. |
| NFR-SEC-07 | partial | Sensitive settings are encrypted and write-only; verify every future integration setting follows the same rule. |
| NFR-USE-01..07 | partial | Responsive portal, wizard, help tips, undo patterns and sample data foundations exist. Perform task timing/tap-count sessions with Koreng staff. |
