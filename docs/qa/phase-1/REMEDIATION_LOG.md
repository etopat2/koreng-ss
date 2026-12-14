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
