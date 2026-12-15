# Design scorecard — Prompt 1.14

Scores use 0–5 for hierarchy (H), spacing (S), colour (C), typography (T), density/whitespace (D), motion/feedback (M), delight (L), consistency (K), accessibility (A), and performance (P). Overall is the mean of those ten scores. Baseline observations apply to the 360, 768, and 1280 px captures in both light and dark browser preferences.

## Before

The dark-preference captures look like light mode because the portal has no user-selectable theme yet. This is a baseline gap, not a capture failure. The public site already has a clear school identity and useful content sections, but several portal screens remain sparse or form-heavy.

| Screen | H | S | C | T | D | M | L | K | A | P | Overall | Three biggest improvements |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| Login | 3 | 3 | 2 | 3 | 3 | 1 | 1 | 2 | 3 | 4 | 2.5 | Add a branded aurora surface; improve button and focus styling; give the form a clearer mobile rhythm. |
| Lock screen | 3 | 3 | 2 | 3 | 3 | 1 | 1 | 2 | 3 | 4 | 2.5 | Add a themed background; improve keypad feedback and spacing; provide a clearer lock-state illustration. |
| Home | 2 | 2 | 3 | 3 | 1 | 1 | 1 | 2 | 3 | 4 | 2.2 | Replace the sparse summary with a Today dashboard; add a useful next-step area; improve the mobile navigation shell. |
| Settings overview | 2 | 2 | 3 | 2 | 1 | 1 | 1 | 2 | 2 | 4 | 2.0 | Group settings into weighted cards; improve navigation hierarchy; add clearer help and save feedback. |
| Settings brand | 2 | 1 | 3 | 2 | 1 | 1 | 1 | 2 | 2 | 3 | 1.8 | Break the long form into sections; preview colours as they change; use a sticky save area and better field spacing. |
| Settings calendar | 2 | 2 | 3 | 2 | 2 | 1 | 1 | 2 | 2 | 3 | 2.0 | Show term dates as a timeline; make add/edit states clearer; improve narrow-screen density. |
| News editor | 2 | 2 | 3 | 2 | 1 | 1 | 1 | 2 | 3 | 3 | 2.0 | Add a distraction-free writing layout; strengthen the title/body hierarchy; improve save and publish feedback. |
| Notice editor | 2 | 2 | 3 | 2 | 1 | 1 | 1 | 2 | 3 | 3 | 2.0 | Clarify message and audience sections; improve date controls; make the action row easier to use on phones. |
| Sync Centre | 2 | 2 | 3 | 2 | 2 | 1 | 1 | 2 | 3 | 4 | 2.2 | Make sync states more visual; prevent the mobile navigation from crowding content; add clear progress and recent activity. |
| Style guide | 3 | 3 | 3 | 3 | 2 | 2 | 2 | 3 | 3 | 3 | 2.7 | Add theme and motion controls; improve mobile preview scale; organize the component catalogue into easier-to-scan sections. |
| Public home | 4 | 3 | 4 | 3 | 3 | 3 | 3 | 3 | 4 | 4 | 3.4 | Improve the compact header and mobile apply action; replace the school-photo placeholder; refine the notice overlay and section rhythm. |

Before captures: [`shots/before/`](shots/before/), 66 PNGs (11 screens × 3 viewport widths × 2 browser colour preferences). Capture command: `npm run shots` with `SHOT_STAGE` unset or set to `before`.

## After

The after set contains 66 captures (11 screens Ã— 3 viewport widths Ã— 2 browser colour preferences). Route headings were asserted in the capture flow so each file corresponds to the named screen. Ratings are based on visual review of the full matrix plus representative 360 px dark and 1280 px light/dark images. A score below 4 remains an open quality item; this prompt is not marked complete until those screens are raised and reviewed.

| Screen | H | S | C | T | D | M | L | K | A | P | Overall | Three biggest improvements still needed |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| Login | 4 | 4 | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 4 | 3.9 | Add better pending/error feedback; use crest artwork without layout shift; verify contrast with school brand overrides. |
| Lock screen | 4 | 4 | 4 | 4 | 4 | 3 | 3 | 4 | 4 | 4 | 3.8 | Add clearer lock-state illustration; refine keypad feedback; validate low-end phone timing. |
| Home | 4 | 4 | 4 | 4 | 4 | 3 | 4 | 4 | 4 | 4 | 3.9 | Improve empty-state text/illustration spacing; finish calendar onboarding; verify the fixed mobile bar never obscures actions. |
| Settings overview | 3 | 3 | 3 | 3 | 3 | 2 | 2 | 3 | 3 | 4 | 2.9 | Move into the shared portal shell; reduce navigation density on phones; add clear save/preview states. |
| Settings brand | 3 | 3 | 4 | 3 | 2 | 3 | 3 | 4 | 4 | 4 | 3.3 | Reduce remaining mobile form density; generate light/dark, favicon/PWA and social variants; use the saved logo variants in document previews. |
| Settings calendar | 3 | 3 | 3 | 3 | 3 | 2 | 2 | 3 | 3 | 3 | 2.8 | Present dates as a usable timeline; add sample-backed after captures; refine mobile record editing. |
| News editor | 4 | 4 | 4 | 4 | 3 | 3 | 3 | 4 | 4 | 4 | 3.7 | Add distraction-free writing mode; improve editor spacing and title hierarchy; replace broken brand mark in the shell header. |
| Notice editor | 4 | 4 | 4 | 4 | 4 | 3 | 3 | 4 | 4 | 4 | 3.8 | Add distraction-free writing mode; group audience and date controls; improve save confirmation feedback. |
| Sync Centre | 4 | 4 | 4 | 4 | 4 | 3 | 3 | 4 | 4 | 4 | 3.8 | Add small queue/history charts; clarify empty and conflict states; avoid the mobile bar overlaying panels. |
| Style guide | 4 | 3 | 4 | 4 | 2 | 3 | 4 | 4 | 4 | 3 | 3.5 | Break the long catalogue into navigable sections; improve mobile preview density; add a reduced-data preview control. |
| Public home | 4 | 3 | 4 | 3 | 3 | 3 | 3 | 3 | 4 | 4 | 3.4 | Continue under Prompt 1.15; replace placeholder school imagery; refine mobile header and section rhythm. |

After captures: [`shots/after/`](shots/after/). The home dashboard and login are the strongest reviewed screens. Settings calendar and audit are weakest, followed by the long mobile style guide. Brand uploads now support a center crop with zoom, but the long settings form still keeps this screen below 4/5. These are candid scores; the 4/5-per-dimension acceptance bar is not yet met across this broad screen set.

## Prompt 1.15 public screens (2026-12-14)

Captured 17 screens at 360, 768 and 1280 px in light and dark (102 PNGs) in `shots/after/`. Scores below reflect the weakest reviewed viewport/theme for each public screen. Home and Contact were inspected at 360 px and 1280 px. The placeholder image and consent panel remain visible limitations; no supplied school photos were present in `docs/assets/photos`.

| Screen | H | S | C | T | D | M | L | K | A | P | Overall | Remaining work |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| Public home | 4 | 3 | 4 | 4 | 3 | 3 | 3 | 4 | 4 | 4 | 3.6 | Replace school-photo placeholder; finish configurable/reorderable sections; add real gallery and partner media. |
| News | 4 | 4 | 4 | 4 | 4 | 3 | 3 | 4 | 4 | 4 | 3.8 | Add richer article imagery and verify dark-mode editorial contrast. |
| Vacancies | 4 | 4 | 4 | 4 | 4 | 3 | 3 | 4 | 4 | 4 | 3.8 | Add verified school-specific vacancy content and richer role cards. |
| Events | 4 | 4 | 4 | 4 | 4 | 3 | 3 | 4 | 4 | 4 | 3.8 | Populate verified events and category artwork. |
| Gallery | 4 | 3 | 4 | 4 | 3 | 3 | 3 | 4 | 4 | 4 | 3.6 | Use consented school photos; refine empty state and mobile album density. |
| Contact | 4 | 3 | 4 | 4 | 3 | 3 | 3 | 4 | 4 | 4 | 3.6 | Cookie panel still occupies substantial space on 360 px; verify actual SMS/email delivery and editor-managed copy. |
| Support Koreng | 4 | 3 | 4 | 4 | 3 | 2 | 2 | 4 | 4 | 4 | 3.4 | Add impact reports and stronger pledge follow-up feedback; confirm permitted payment choices. |

Prompt 1.15 remains partial: the public-page axe and narrow-screen checks passed after applying the migration and updating the consent/form selectors, but each score remains below 4. The mobile Apply bar is hidden on form pages so it no longer covers the enquiry form. The best reviewed public pages are News and Vacancies (3.8); Support Koreng is weakest (3.4) until impact reporting and submission follow-up are finished.

## Prompt 1.16 settings screens (2026-12-14)

Reviewed after captures: 22 screens across 360/768/1280 px and light/dark preferences (132 PNGs). New class, assessment, template and audit screens were checked at 360 px light and 1280 px dark. Ratings remain below the required 4/5 bar where plain JSON editing, dense navigation, or unfinished media/design work remains.

| Screen | H | S | C | T | D | M | L | K | A | P | Overall | Three biggest improvements still needed |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| Settings classes and colour chart | 3 | 3 | 4 | 3 | 3 | 2 | 2 | 3 | 4 | 4 | 3.1 | Replace empty-state mismatch in captured sample data; improve mobile navigation density; refine class colour and teacher editing. |
| Assessment setup | 3 | 3 | 3 | 3 | 3 | 2 | 2 | 3 | 4 | 4 | 3.0 | Replace JSON configuration with guided assessment rows; validate weight totals; show scale and aggregation previews while editing. |
| Document templates | 4 | 4 | 4 | 4 | 4 | 3 | 3 | 3 | 4 | 4 | 3.7 | Improve template navigation styling; provide a more realistic print preview; wire real document consumers in later phases. |
| Settings audit and hygiene | 3 | 3 | 3 | 3 | 2 | 2 | 2 | 3 | 4 | 4 | 2.9 | Separate import/reset actions from audit history; add filters/pagination for restoreable changes; improve the small-screen layout. |

The full after set is in [`shots/after/`](shots/after/). Settings class screenshot evidence shows the editor and print controls, but the shot mock has no seeded classes. Do not close Prompt 1.16 from this scorecard until all touched screens meet 4/5.

## Prompt 1.17 integration screens (2026-12-14)

Legacy SMS settings were captured before changes and the new SMS and SchoolPay settings routes after changes at 360/768/1280 px in light and dark (18 PNGs). Ratings are based on the narrow 360 px layout, which is the most constrained. The SMS page remains long because readiness controls must be reviewed together with connection settings, message composition and the outbox. It stays below the requested 4/5 bar.

| Screen | H | S | C | T | D | M | L | K | A | P | Overall | Remaining work |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| Integrations · SMS messaging | 3 | 3 | 4 | 4 | 2 | 3 | 3 | 3 | 4 | 4 | 3.3 | Split settings, readiness and outbox into short mobile sections; add an operator-facing retry queue; connect event templates and bulk audiences. |
| Integrations · SchoolPay | 4 | 4 | 4 | 4 | 4 | 3 | 3 | 4 | 4 | 4 | 3.8 | Add provider-verified account setup and richer transaction filter/status states; finish the admin experience after ledger matching arrives in 2.05. |

## Prompt 1.18 offline UI review (2026-12-15)

The Sync Centre after matrix was refreshed for this prompt (360/768/1280, light/dark). The 360 px screen scores **3.6/5**: transfer budget status is legible (hierarchy 4, colour 4, typography 4, accessibility 4), while content density and panel overlap with the floating navigation score 2; shell logo rendering and lower-panel spacing score 3. Performance is 4. Fix the navigation overlap and logo before claiming the 4/5 bar. The revocation dialog is not represented by a screenshot in this matrix and has no visual score yet.

The Users and devices screen now has before/after captures at all three widths and both themes. The 360 px light review scores **2.8/5** (H 3, S 3, C 3, T 3, D 2, M 2, L 2, K 3, A 4, P 4): the device recovery guidance is readable, but the legacy account creation/import form dominates the page and device telemetry is buried near the bottom. Split account management from device health and make the recovery state compact before claiming the 4/5 bar.

## Prompt 2.01 student screens (2026-12-15)

The student list and add-learner screen are new, so no before-screen existed. After captures cover 360, 768, and 1280 px in light and dark. Review at each size found clear hierarchy, readable fields, visible focus outlines, and a single-column mobile form. The shell's mobile bottom navigation is hidden while the form is open so it does not cover inputs. The empty list stays readable and the import panel is collapsed until requested.

| Screen | H | S | C | T | D | M | L | K | A | P | Overall | After notes |
| --- | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | ---: | --- |
| Student list | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4.0 | Search, empty state, pending-number copy and primary add action read clearly at phone size; the list uses class-colour swatches when available. |
| Add/edit learner | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4 | 4.0 | Inputs stack on phones and use the approved surfaces; offline-save guidance and the pending-number decision are visible before the form. |

After evidence: [`students-360-light.png`](shots/after/students-360-light.png), [`students-1280-light.png`](shots/after/students-1280-light.png), [`student-new-360-dark.png`](shots/after/student-new-360-dark.png), and [`student-new-768-light.png`](shots/after/student-new-768-light.png). The full 12-image student set is in [`shots/after/`](shots/after/).

