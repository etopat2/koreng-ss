# Design System v2 - "Dawn UI" (modern, luminous, alive)

This document **overrides** `DESIGN_SYSTEM.md` wherever they differ (including "dark mode out of scope", which is now IN scope). Keep the Koreng brand (crimson, navy, green, sky, Dawn Gold, Poppins/Source Sans) but change how it feels: from "form-filled admin template" to a **premium, calm, delightful product** in the spirit of Linear, Stripe Dashboard, Vercel, Arc, Notion and Apple Health, warmed by the Koreng sunrise motif.

**Constraint that makes it real:** Koreng users have cheap Android phones, 3G and intermittent power. "Futuristic" here means refined craft, fluid motion and smart interactions built with **CSS, SVG and a few KB of JS**, never heavy WebGL, video backgrounds or big animation libraries.

## 1. Feel (keywords)
Luminous · layered · spacious · confident · friendly · alive (small motion, instant feedback) · proud of Koreng. Avoid: flat grey boxes, dense bordered tables, default browser controls, tiny low-contrast text, stacked cards of identical weight, walls of form fields.

## 2. Tokens v2 (extend `tokens.css`; keep v1 names working)
- **Surfaces** `--surface-0` (page) `--surface-1` (card) `--surface-2` (raised) `--surface-3` (overlay), plus **dark equivalents** under `[data-theme="dark"]` and `prefers-color-scheme` (user setting: Auto/Light/Dark/High-contrast). Dark page = navy-950 `#0C1826`, cards `#13263A`, text `#E8EEF4`, brand colours adjusted for contrast (crimson `#E5486A`, gold stays, sky `#6BB7E0`, green `#3FBF73`).
- **Gradients**: `--grad-dawn` (navy-900 -> navy-700 with a warm gold/crimson glow at 15% in a corner), `--grad-sun` (gold -> coral), `--grad-sky` (sky-tint -> white), subtle `--aurora` (three blurred radial blobs, navy/sky/gold at 12-18% opacity; animate transform only, very slowly, off for reduced motion).
- **Glass**: `--glass` = surface at 72% + `backdrop-filter: blur(16px) saturate(140%)` with a solid fallback via `@supports not (backdrop-filter)`; hairline border `1px rgba(35,64,95,.10)` (dark: `rgba(255,255,255,.10)`), inner highlight `inset 0 1px 0 rgba(255,255,255,.6)`.
- **Radius**: 8, 12, 16, 24, 32, full. Cards 20-24. **Shadows** 3 levels (sm/md/lg) navy-tinted, plus coloured glow for primary buttons (`0 6px 20px -6px crimson/45%`).
- **Fluid type** with `clamp()`: display 36-64, h1 28-40, h2 22-30, h3 18-22, body 16, small 14. Poppins for display/headings (tight tracking -0.01em on large), Source Sans 3 for UI/body, `font-variant-numeric: tabular-nums` on numbers. Big numerals (stat cards) in Poppins 700.
- **Spacing** 4 px grid, generous section padding (public 72-120 px desktop, 48-64 mobile).
- **Focus**: 3 px sky ring + soft glow. **Selection** colour in brand gold-tint.

## 3. Motion system (tokens + utilities)
Durations 90 / 160 / 240 / 400 ms. Easings: `--ease-out`, `--ease-in-out`, and a spring via `linear()` (with cubic-bezier fallback). Only animate `transform` and `opacity` (and `clip-path`). Patterns:
1. **Route transitions** with the View Transitions API (fallback: fade-up 160 ms); shared-element transition for list -> detail headers and the active nav pill.
2. **Staggered entrances** for lists/cards (20-40 ms steps, max 8 items).
3. **Press feedback**: buttons/tiles scale .98 on press, spring back; ripple-free.
4. **Success moments**: SVG stroke-draw check, gentle gold shimmer; tiny **confetti-lite** (CSS, 24 particles) only for milestones (first sync, setup finished, term results published).
5. **Skeleton shimmer** and optimistic UI; no blocking spinners.
6. **Scroll-driven** reveals on the public site using `animation-timeline: view()` with IntersectionObserver fallback.
7. Respect `prefers-reduced-motion` (replace with opacity fades), `prefers-reduced-data` and `navigator.connection.saveData` (disable aurora, counters, heavy images).
8. Optional haptics (`navigator.vibrate(8)`) on confirm/undo, user-controllable, off for reduced motion.

## 4. Portal layout and navigation
- **Desktop**: slim glass **icon rail** that expands on hover/pin into a grouped sidebar (crest mark on top, sections, active item = gold bar + soft glow), glass top bar with breadcrumb, **command palette (Ctrl/Cmd+K)** with fuzzy search over pages, learners, staff, actions ("Record payment", "Enter marks") from local data (works offline), keyboard shortcuts overlay (`?`), and a right-side **context drawer** for quick details instead of full page jumps.
- **Mobile**: floating pill **bottom bar** with a sliding active indicator, centre **speed-dial FAB** (role-based quick actions), large-title collapsing headers, **bottom sheets with drag handle and snap points**, swipe actions on list rows (e.g. swipe = mark present / call guardian), pull-to-refresh = sync.
- **Home = "Today"** (bento grid): time-aware greeting with name and a term-progress ring; "Next up" tasks; role tiles; sync card (state, pending count, last synced, one-tap sync); announcements; mini charts (sparklines, radial progress, heat-strip); install/offline coach marks. Everything tappable, nothing decorative without purpose.
- **Onboarding**: first-run product tour (spotlight steps), role-aware checklists with progress and celebration, contextual help drawer with plain-language answers (offline cached).
- **Density toggle** (Comfortable/Compact) and saved table views.

## 5. Components (upgrade every v1 component; add the new ones)
Buttons (primary gradient + glow, secondary glass, ghost, destructive with confirm), **floating-label inputs**, segmented control, chips/filters, switches with micro-motion, steppers with animated progress line, **DataTable v2** (glass sticky header, zebra tint, inline expand, row selection bar, density, column menu, saved views, card mode on mobile), **BentoGrid/BentoCard**, StatCard with sparkline, RadialProgress, Heat-strip, SparkBar, Timeline, Avatar stack, Badge/Pill, Toast stack with Undo, Tooltip, Popover, Command palette, Speed dial, BottomSheet, Drawer, Tour/Coachmark, EmptyState with illustrated scenes (hills, sunrise, book from the crest), Skeletons, Banner (offline/sync) with state-coloured glow, `AuroraBackground`, `SunRays` (animated, CSS only), `RibbonTitle`, `ArchPhoto`.
Charts: hand-rolled SVG (no heavy chart lib) with accessible text alternatives.

## 6. Public website (immersive but light)
- **Glass header** that condenses on scroll with a scroll-progress hairline; mobile sticky "Apply now" bar.
- **Hero**: aurora background + animated sun rays + crest, kinetic headline reveal ("Unity Fosters Change"), two clear CTAs, subtle parallax via CSS (no JS parallax libs), real school photo in an arch frame.
- **Key figures** with count-up on view; **Why Koreng** as a bento grid; **Our story** as a scroll-linked timeline (2017 -> today); **News/Vacancies** cards with hover lift; **Gallery** masonry with fullscreen lightbox (swipe, keyboard, preload); **Partners** marquee (pause on hover, static for reduced motion); CTA band with gradient; footer with gold hairline and map card.
- **Page transitions** (View Transitions), skeleton placeholders for dynamic blocks, optimised images (`srcset`, WebP/AVIF, LQIP blur-up), dark mode supported.
- Budgets: home initial JS <= 60 KB gz, CSS <= 40 KB gz, LCP <= 2.5 s on Fast-3G emulation, CLS < 0.05, TBT < 200 ms; portal initial route JS <= 180 KB gz.

## 7. Accessibility and inclusion (unchanged bar, higher polish)
WCAG 2.2 AA in light AND dark, visible focus, keyboard everywhere (incl. palette, sheets, tables), 44 px targets, reduced motion/data modes, no colour-only meaning, sunlight-readable contrast mode, screen-reader labels for charts and sync states.

## 8. Design QA process (mandatory for every UI task)
1. Add `npm run shots`: Playwright captures every key screen at 360, 768 and 1280 px in light and dark into `docs/qa/phase-1/shots/{before,after}/`.
2. Score each screen 0-5 on: hierarchy, spacing rhythm, colour harmony, typography, density/whitespace, motion/feedback, delight, consistency, accessibility, performance. Record in `docs/qa/phase-1/design-scorecard.md`.
3. **Any score below 4 is fixed before the task is reported done.** Include before/after notes and the three biggest improvements per screen.
4. Never ship a default-looking element (browser select, unstyled table, plain list of links).
