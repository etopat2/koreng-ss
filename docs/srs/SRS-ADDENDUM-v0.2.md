# SRS Addendum v0.2 (updated 12 Dec 2026, includes v0.3 decisions) - owner decisions (these override SRS v0.1)

Date: 11 December 2026. Source: owner's edits to SRS v0.1 (section 4.5 and answers in 13.2) plus build decisions.

## Owner decisions
1. **Boarding exists** (hostel students). Keep a settings switch `boarding.enabled` (default ON for Koreng, can be turned off). When OFF, hide all boarding UI, fee items and reports. Boarding is promoted from "Could" to **Should**: dormitories/hostels, bed allocation, boarder flag on student, boarding fee items, exeat log, hostel roll call (see prompts 2.07 and 5.03).
2. **SMS**: build the full SMS module now with the provider **Africa's Talking** (adapter pattern, others can be added). Two switches in Settings: `sms.enabled` (module on/off) and `sms.live_enabled` (default OFF). With live OFF the app runs in **simulation**: messages are composed, queued and shown in the outbox as "Not sent - live SMS is off"; nothing reaches the provider. All provider settings (username, API key, sender ID, sandbox/production, delivery-report secret, price per SMS) are editable in the UI, stored encrypted. Recommended sender ID **KORENGSS** (max 11 characters; registration with the operators can take about 3 weeks). Going live requires a readiness check, a successful test send and admin password re-entry. See `docs/integrations/sms.md`.
3. **A-Level will come later**: design for S.1-S.6 now. Levels S5/S6 are seeded but inactive (`levels.active=false`, setting `alevel.enabled`). Data model must support subject combinations (e.g. PCM, BCG), principal vs subsidiary subjects, UACE grading, and S4->S5 promotion. Do not build A-level screens until prompt 5.03, but never hard-code "O-level only" assumptions.
4. **Grading and report cards**: ship **3 grading systems** and **4 report-card formats** in Ugandan style; admins choose per level/year in Settings. Definitions and defaults are in `docs/uganda/GRADING_AND_REPORTS.md`. All numbers are editable defaults, not fixed rules.
5. **T-shirt colour groups (houses, clubs, sports, classes)**: a configurable colour module with kinds `class`, `house`, `club`, `sport` and `other` (extensible later). **Right now T-shirt colours identify classes: every class has a different colour**, so the system must let an admin assign a colour to each class (with a warning if two active classes share a colour), show the colour on class lists, student profiles and ID checks, and let a learner's colour follow the class automatically on promotion. Houses, clubs and sports teams get their own colours/names when the school starts using them; nothing is hard-coded and nothing is seeded except the colour kinds. Include a printable colour chart (class -> colour).
6. **Domain**: not registered yet. Use `APP_URL` config and a Settings field `school.website_domain`; never hard-code a domain. Owner is the registered contact and the system + backup administrator.
7. **SchoolPay**: the school has a SchoolPay account and code, but for now **the bursar records fees manually in the app after confirming each payment** (method "SchoolPay (manually confirmed)" with the SchoolPay receipt/transaction number). The full SchoolPay integration (credentials, learner payment codes, pull sync, reconciliation, exceptions, simulator) is built now but stays dormant behind `schoolpay.live_enabled` (default OFF). All keys/passwords/URLs are configurable in the UI (encrypted, write-only). When the owner later switches it on, provider transactions are reconciled against the manual entries (no double counting). See `docs/integrations/schoolpay.md`.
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
