# Koreng SS Brand (chosen: "Dawn crest")

## Emblem
Assets live in `assets/brand/` (copy to `public/brand/` in prompt 1.02): `koreng-crest.svg` (master), `koreng-crest-1600.png`, `koreng-crest-512.png`, `koreng-logo-horizontal.svg/png` (navbar/letterhead), `koreng-mark.svg` + PWA icons (`icon-192.png`, `icon-512.png`, `icon-maskable-512.png`, `apple-touch-icon-180.png`, favicons).
- Crest meaning: sunrise = a new dawn and "change"; open book = learning; hills = the three parishes (Koreng, Kamailuk, Kadacar) and the Teso landscape; stream = clean community water; ribbon = the motto; arched name = the school.
- The crest contains the school name: use the **horizontal lockup** wherever the crest is smaller than ~120 px; use the **mark** (sun + book) for app icons, favicons and tiny spaces.
- Clear space = height of the ribbon text on all sides. Never stretch, recolour or put on busy photos without a white/navy plate. Logo, taglines and colours are all editable in Settings (the SVG files are the defaults).

## Colour tokens (CSS variables + Tailwind theme)
| Token | HEX | Use |
|---|---|---|
| `--kss-crimson` (primary) | `#C8203F` | Primary buttons, key links, active states (white text contrast 5.6:1) |
| `--kss-crimson-700` | `#A91834` | Hover/pressed |
| `--kss-ribbon` | `#EB2351` | Large graphics only (not small text) |
| `--kss-navy` (secondary) | `#23405F` | Headers, sidebar, footer, table headers (10.7:1 on white) |
| `--kss-navy-900` | `#15293F` | Sidebar background, hero overlays |
| `--kss-navy-100` | `#E3EAF2` | Subtle fills, borders |
| `--kss-green` | `#1E7A3C` | Success, present, paid (text-safe) |
| `--kss-green-bright` | `#00A04A` | Fills/charts only |
| `--kss-green-tint` | `#E3F4E9` | Success backgrounds |
| `--kss-sky` | `#3F99CB` | Fills, info icons |
| `--kss-sky-text` | `#1F6F9F` | Info text/links (5.5:1) |
| `--kss-sky-tint` | `#E6F2F9` | Info banners, zebra rows |
| `--kss-gold` (Dawn Gold) | `#F4B01E` | Accent from the crest sun: highlights, focus accents, badges, rating stars. Never for text on white |
| `--kss-gold-tint` | `#FEF3D6` | Warning/highlight backgrounds (pair with `#7A5300` text) |
| `--kss-coral` | `#EB4342` | Illustration/warm badges |
| `--kss-ink` | `#14202B` | Body text (16.5:1) |
| `--kss-slate` | `#5B6B7A` | Secondary text (5.5:1) |
| `--kss-line` | `#DCE4EC` | Borders and dividers |
| `--kss-mist` | `#F4F7FA` | Page background |
Semantic: success = green, warning = gold-tint + dark gold text, danger = crimson, info = sky-text. House/club colours are data (Settings), not tokens.
Ratio guide: about 60% white/mist, 30% navy and tints, 10% crimson with gold sparingly.

## Typography
- **Poppins** 600/700/800: headings, buttons, nav. **Source Sans 3** 400/600/700: body, forms, tables, reports (tabular figures for marks and money). **Source Serif 4** 400/600: certificates, admission letters, pull quotes.
- Self-host with `@fontsource` packages, latin subset, WOFF2, preloaded and precached. Fallback: `system-ui, "Segoe UI", Roboto, Arial, sans-serif`.
- Scale (px): 12, 14, 16 (body), 18, 20, 24, 30, 36, 48. Line height 1.5 body / 1.2 headings. Minimum 14 px.

## Voice
Warm, plain, community-first, proud but humble. Short sentences. Examples: "Your marks are saved on this phone." / "No signal? No problem. We will upload when you are back online."

## Signature motifs (use sparingly, they create harmony)
1. **Sunrise rays**: thin gold rays fanning from a half-sun, used as a hero backdrop, section divider and empty-state illustration (SVG component `SunRays`).
2. **Ribbon heading**: crimson ribbon label with notched ends for key section titles (public site) - `RibbonTitle` component.
3. **Arch frame**: rounded-top "window" crop for photos (echoes the crest arch) - `ArchPhoto` component.
4. **Open-book bullet**: tiny book glyph as list marker in public copy.
