# SRS Addendum v0.2 - owner decisions (these override SRS v0.1)

Date: 11 December 2026. Source: owner's edits to SRS v0.1 (section 4.5 and answers in 13.2) plus build decisions.

## Owner decisions
1. **Boarding exists** (hostel students). Keep a settings switch `boarding.enabled` (default ON for Koreng, can be turned off). When OFF, hide all boarding UI, fee items and reports. Boarding is promoted from "Could" to **Should**: dormitories/hostels, bed allocation, boarder flag on student, boarding fee items, exeat log, hostel roll call (see prompts 2.07 and 5.03).
2. **SMS switch**: `sms.enabled` in Settings (default OFF until provider credentials are entered). When OFF, no SMS is sent and the UI says so clearly; in-app notices and print remain. Recommended sender ID: **KORENGSS** (max 11 characters; to be registered with the SMS aggregator). Provider is an adapter (Africa's Talking first, others later).
3. **A-Level will come later**: design for S.1-S.6 now. Levels S5/S6 are seeded but inactive (`levels.active=false`, setting `alevel.enabled`). Data model must support subject combinations (e.g. PCM, BCG), principal vs subsidiary subjects, UACE grading, and S4->S5 promotion. Do not build A-level screens until prompt 5.03, but never hard-code "O-level only" assumptions.
4. **Grading and report cards**: ship **3 grading systems** and **4 report-card formats** in Ugandan style; admins choose per level/year in Settings. Definitions and defaults are in `docs/uganda/GRADING_AND_REPORTS.md`. All numbers are editable defaults, not fixed rules.
5. **Houses, clubs and colours module**: configurable houses (name, colour(s), motto, house master), clubs/societies (name, patron, meeting day), and colour sets (e.g. T-shirt/uniform colours) that can be assigned to students. Red and royal-blue T-shirts exist at the school; their meaning is not yet known, so nothing is hard-coded.
6. **Domain**: not registered yet. Use `APP_URL` config and a Settings field `school.website_domain`; never hard-code a domain. Owner is the registered contact and the system + backup administrator.
7. **SchoolPay**: the school already has a SchoolPay account and school code. Credentials are entered in Settings (encrypted) and `.env`, never committed. See `docs/integrations/schoolpay.md`.
8. **Devices and connectivity**: 10 PCs (office PCs on a USB dongle, hotspot planned), all teachers have smartphones on personal prepaid data. Therefore: tiny payloads, background sync that respects metered data, a "Wi-Fi/dongle only for big files" option, and no feature that needs constant connectivity.
9. **Legacy data**: 2024+ student marks, fee payments and staff lists exist in Word/Excel. Provide Excel import templates with dry-run validation (prompt 2.01 and 2.03).
10. **Public site language**: English at launch. Keep all public copy in lang files so Ateso can be added later.
11. **Photos of learners are cleared for public use.** Still keep a per-photo "public" flag and an easy way to hide a photo.

## Technology decision (replaces SRS section 11)
Laravel 13 monolith + Vue 3 SPA portal (offline-first, IndexedDB) + Blade public site. See `docs/architecture/ARCHITECTURE.md`.

## Brand decision
The chosen emblem is the "Dawn crest" (sunrise, open book, hills, stream, arched school name, motto ribbon). The sun adds a **Dawn Gold** accent to the palette in SRS section 3.3. See `docs/design/BRAND.md`.

## Roadmap alignment
Prompts follow SRS section 12: Phase 0 setup, Phase 1 foundations and public face, Phase 2 admissions and money, Phase 3 academics, Phase 4 people and resources, Phase 5 insight, extras and go-live.
