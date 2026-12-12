# How to use this kit

1. Create the Laravel project (`prompts/phase-0/0.00-manual-setup-checklist.md`).
2. Copy this kit's `AGENTS.md`, `docs/`, `prompts/` and `assets/` into the project root and commit.
3. Open the project in VS Code with Codex. Run `prompts/phase-0/0.01-orientation-and-build-plan.md`.
4. Continue through `prompts/INDEX.md` in order, using the rhythm and templates in `prompts/README.md`.
5. At the end of each phase, run the QA prompt and tick the human acceptance checklist before starting the next phase.

What is inside
- `AGENTS.md` - standing rules Codex reads automatically (keep under ~12 KB).
- `docs/srs/` - your SRS (v0.1 with your edits) plus `SRS-ADDENDUM-v0.2.md` that records your decisions (boarding, SMS switch, A-level, grading systems, houses/clubs, SchoolPay).
- `docs/architecture/` - Laravel + Vue offline-first architecture and the sync protocol.
- `docs/design/` - brand tokens (Dawn crest, palette incl. Dawn Gold, fonts) and the design system.
- `docs/uganda/GRADING_AND_REPORTS.md` - the 3 grading systems and 4 report formats (editable defaults to confirm with the DOS).
- `docs/integrations/schoolpay.md` - paste the official SchoolPay docs here before prompt 2.05.
- `assets/brand/` - crest SVG/PNG, horizontal logo, app mark, PWA icons, favicons.
- `prompts/` - 43 ordered prompts across Phases 0 to 5 with QA prompts and human acceptance checklists.
