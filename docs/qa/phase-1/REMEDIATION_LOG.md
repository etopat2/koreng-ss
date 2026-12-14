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
