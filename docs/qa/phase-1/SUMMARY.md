# Phase 1 QA summary

## Prompt 1.19 re-audit (15 December 2026)

This is a document/code re-audit, not a production acceptance. The tree includes daily local backup scheduling, a production HTTP runbook, and a three-staff usability script. The release remains **not ready**: full check suites and screenshots did not complete in this session; no current multi-route Lighthouse set, full theme/viewport axe matrix, separate-MySQL restore rehearsal, staff sessions, owner content/privacy approvals, or production-domain validation is available. `npm audit --omit=dev` reports four moderate transitive `glob`/`minimatch` advisories via the PWA build chain. Do not create the v0.1.1 release tag until these gates are resolved or explicitly accepted by the owner. See the latest remediation log entry for evidence and limits.

Review date: 13 December 2026. This is a code and local-browser review. It is not production release approval.

## Acceptance criteria

| Acceptance item | Result | Evidence / action needed |
|---|---|---|
| Teacher enters a full class of marks offline and syncs without loss or duplicates | NOT MET — later phase | Marks and class workflows are not built in Phase 1. Run this drill after Phase 3 assessment is available. |
| Bursar records offline payments and reconciles a SchoolPay test notification | NOT MET — later phase | Fees ledger and SchoolPay workflow are Phase 2. Run the reconciliation drill before money workflows go live. |
| Administrator changes logo, colours, tagline, grading and fees and sees updates | PARTIAL | Colour/tagline and theme update are exercised by Playwright; grading schemes are editable copies. Logo upload/crop and fee configuration are incomplete. |
| Visitor on low-end phone over 3G loads home/vacancies and submits application | PARTIAL | A 360 px throttled-3G website test passes; vacancies pages exist. Student application submission is later phase. |
| Class report cards print and QR verification works | NOT MET — later phase | Reporting and results verification are Phase 3. |
| Backup restore demonstrated end to end | PARTIAL | Automated SQLite database+storage round trip passes. Owner must witness restore on a separate MySQL database on the intended host. |

## Automated checks

| Check | Result | Notes |
|---|---|---|
| `composer check` | PASS | Pint and Larastan pass; Pest: 69 tests, 473 assertions. |
| `npm run typecheck` | PASS | Vue/TypeScript check. |
| `npm run test` | PASS | Vitest: 23 tests across 11 files. |
| `npm run build` | PASS | Vite production build completes. Vite reports an existing ineffective dynamic import for sync crypto. |
| Playwright suite | PASS | 22 tests passed across desktop and mobile Chromium runs. Includes login/PIN/offline reload, offline News + Notice create/delete, reconnect sync and second-context visibility; setup/brand flows; install/update/storage; and a throttled 3G public-site check. |
| Axe | PASS | No WCAG 2.1 A/AA axe violations across 19 public routes, portal login and Sync Centre in desktop and mobile Chromium runs. |
| Lighthouse mobile | PARTIAL | Existing homepage report is retained at `lighthouse-public.json`. It reports Performance 0.99, Accessibility 1.00, Best Practices 0.96, SEO 1.00 (captured 2026-12-13 10:11 UTC). This turn could not obtain a Lighthouse CLI run for News, Vacancies and Portal Login. |

## Security review

- Route authorization is listed in `AUTHZ-MATRIX.md`; API route definitions were checked against Sanctum, active-device middleware, controller permission checks, school scopes and throttles.
- Added baseline CSP, HSTS-on-HTTPS, X-Content-Type-Options, Referrer-Policy, X-Frame-Options and Permissions-Policy response headers.
- Upload requests enforce allowed extensions/MIME types and a 20 MB limit, and store uploads on the private disk. Malware scanning is not configured.
- Contact submission has validation, a honeypot and an IP rate limit. Public read access to enquiry records is not routed.
- Settings secrets are encrypted/write-only. Review each newly added integration key before enabling a live provider.
- Production HTTPS redirects, reverse-proxy trust, CORS allow-listing (if host-separated), CSP nonce rollout and MySQL restore permissions need deployment review.

## Owner verification before live use

1. Install on an Android phone used by a teacher; open once online, switch airplane mode on, reload, unlock by PIN and create a News/Notice update.
2. Reconnect on a weak mobile connection and confirm the server and a second device show one copy of each change.
3. Review consent and the real public photographs, leadership, contacts, admissions dates, fees and school statements before publishing them.
4. Restore a fresh backup into a separate MySQL database on the proposed production host and verify key tables and files.
5. Capture Lighthouse mobile reports for `/`, `/news`, `/vacancies` and `/portal/login` on the production-like host. Repeat on a lower-cost Android phone and validate accessibility with keyboard and screen reader.
6. Confirm HTTPS, backup destination/retention, and account recovery email before inviting real staff.

## Known gaps

Phase 1 is a foundation, not the complete school MIS. Coverage details are in `COVERAGE.md`. The E2E suite does not yet exercise two-device conflicting edits, device revocation, or a real install prompt acceptance. Fee/admissions/assessment/reporting modules, SMS delivery, parent-child and teacher-class data scopes, resumable uploads, complete offline work for future modules, malware scanning, and school-LAN sync remain outstanding. Public media download delivery and image upload variants also need completion.
