# Open questions and assumptions log
Codex: append here whenever you make a configurable assumption. Format: `- [prompt id] question / assumption / default chosen`.

## Owner questions (from BUILD_PLAN) - answered 12 Dec 2026
1. T-shirt colours: currently denote **classes** (each class a different colour). Build colour groups for class, house, club, sport (and other) for future expansion. Class colour names to be entered by the owner in Settings. Needed before 2.01.
2. SchoolPay: **deferred**. Bursar records payments manually after confirmation. Full integration structure and UI settings are built behind `schoolpay.live_enabled` (default OFF). Official docs/credentials needed only for `prompts/later/L1-schoolpay-go-live.md`.
3. SMS: provider **Africa's Talking** chosen; module fully built behind `sms.live_enabled` (default OFF, simulation mode). Sender ID `KORENGSS` to be registered later (about 3 weeks). Credentials needed only for `prompts/later/L2-sms-go-live.md`.
4. Grading defaults reviewer: Director of Studies (Headteacher approves). Needed before 3.03; use last term's real report cards as test data.
