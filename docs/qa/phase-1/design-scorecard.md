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

Pending the Prompt 1.14 redesign and final screenshot review.
