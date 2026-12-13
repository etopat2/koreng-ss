# Codex prompt pack - Koreng SS platform (Laravel)

Run prompts **in order**. Each file is self-contained: copy its whole content into Codex (VS Code, agent mode) with the project root open. Codex reads `AGENTS.md` automatically, so prompts stay short and refer to docs by path.

## Order and gates
| Phase | Prompts | Gate before moving on |
|---|---|---|
| 0 Setup | `phase-0/0.00` (you), `0.01` | App boots; Codex quotes AGENTS.md rules |
| 1 Foundations and public face | `1.01` to `1.12`, then `1.13` QA | `phase-1/QA-human-acceptance-checklist.md` fully ticked |
| 1R Remediation (after the gap audit) | `1.14` to `1.19` (run in order) | Backlog in `docs/qa/phase-1/REMEDIATION_BACKLOG.md` closed or deferred with reasons; design scorecard >= 4 |
| 2 Admissions and money | `2.01` to `2.07`, then `2.08` QA | Phase 2 checklist ticked (SchoolPay and SMS run in manual/simulation mode; go-live later with `prompts/later/`) |
| 3 Academics | `3.01` to `3.06`, then `3.07` QA | Phase 3 checklist ticked |
| 4 People and resources | `4.01` to `4.06`, then `4.07` QA | Phase 4 checklist ticked |
| 5 Insight, extras, go-live | `5.01` to `5.06` | Phase 5 checklist ticked, then go live |

Why this order: the design system, settings, identity and the **sync engine** come first because every module depends on them. Admissions and fees come before marks because Term 1 intake and fee collection are the first real needs; academics follow so report cards are ready for the first end-of-term exams (see SRS section 12).

## Rhythm for every prompt
1. New branch (`git switch -c feat/<id>-<slug>`).
2. Paste the prompt; ask Codex to **plan first**; approve the plan.
3. Let it build; run `composer check && npm run test && npm run build`.
4. Try it by hand on a phone and in Chrome DevTools (Application tab, Offline checkbox).
5. Review `git diff`, ask for fixes, merge, tag at phase ends.

## Later: switching integrations on
`prompts/later/L1-schoolpay-go-live.md` and `L2-sms-go-live.md` are run only when you have real credentials (and, for SchoolPay, the official docs). Nothing else depends on them.

## Fix-up template (paste after a prompt when something is off)
```
The work for prompt <id> needs changes. Problems I found:
1. <what you saw, where, steps to reproduce, what you expected>
2. ...
Please: (a) explain the root cause in two sentences, (b) fix it with the smallest clean change, (c) add or update a test that would have caught it, (d) run the checks, (e) report back. Do not refactor unrelated code.
```

## Review template (paste when you want a second pair of eyes)
```
Review the changes on this branch against AGENTS.md and the docs it names. Check: offline behaviour, authorisation on every endpoint, validation, money/marks integrity, accessibility, copy tone, design-system adherence, test quality. List findings by severity with file/line and a suggested fix. Do not change code yet.
```

## Visual polish template (when it works but does not yet feel right)
```
Polish the screens built in this branch to the Koreng design standard in docs/design/DESIGN_SYSTEM.md. Audit at 360, 768 and 1280 px: spacing rhythm (4 px grid), type scale, alignment, colour use (tokens only), focus states, empty/loading/error states, copy tone. Make the changes, then show before/after notes. Keep behaviour identical and tests green.
```

## When Codex gets stuck or drifts
Reply: "Stop. Re-read AGENTS.md and the docs named in the prompt, summarise the constraints that apply, then continue." If a prompt is too big for one run, tell Codex to split it into numbered sub-steps and commit after each.

## Keeping the docs alive
After any decision, ask Codex to update the relevant doc (`SRS-ADDENDUM`, `ARCHITECTURE`, `DESIGN_SYSTEM`, `OPEN_QUESTIONS`). Docs are part of the product; AGENTS.md must stay under ~12 KB.
