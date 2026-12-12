# Phase 2 - Human acceptance checklist
- [ ] Import a real (copied) class list from Excel: dry-run shows sensible warnings; commit; spot-check 10 learners.
- [ ] Add a learner offline on the phone; after sync the official admission number appears.
- [ ] Submit a public application on a weak connection; staff see it; convert to a student; admission letter prints well.
- [ ] Record 10 payments offline (cash, MoMo, bank slip); print receipts on A5 and the thermal printer (if available); sync; compare totals with the paper cash book to the shilling.
- [ ] Record SchoolPay payments manually after confirming them (receipt number required; duplicate numbers refused). Run the **simulator** to see the live-mode flow, exceptions queue and reconciliation; confirm the Live switch is OFF and cannot be turned on without readiness checks.
- [ ] SMS in simulation: notices and fee messages appear in the outbox as "Not sent - live SMS is off". Open the SMS settings page, check every field exists (username, API key, sender ID, sandbox/production), and that the Live switch is guarded.
- [ ] Turn Boarding on: allocate beds, record an exeat, do a roll call; turn it off: menus vanish, data remains.
- [ ] Bursar says the cash-up and arrears reports match how the school really works.
