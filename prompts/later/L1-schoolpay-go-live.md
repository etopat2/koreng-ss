# Prompt L1 - SchoolPay go-live (run only when you have the official docs and credentials)

**Before running:** paste the official SchoolPay API documentation into `docs/integrations/schoolpay.md` (section "To paste before the go-live prompt"). Have the school code and API password ready, but **do not paste secrets into Codex or git**; you will type them in the app's SchoolPay settings page.

## Do
1. Compare the official docs with the existing `SchoolPayGateway`, mapping classes, config and fixtures. List every difference (endpoints, hashing, fields, statuses, date formats, rate limits, error codes).
2. Update the adapter, mappings, fixtures and contract tests to match the official docs exactly. Keep the simulator realistic with the corrected fields.
3. Implement the webhook/callback only if the docs describe one; otherwise leave it disabled.
4. Write `docs/runbooks/SCHOOLPAY_GO_LIVE.md`: step-by-step switch-on (enter credentials in the UI, Test connection, map learner codes, run a dry reconciliation window, switch Live ON, watch the exceptions queue for a week), rollback (switch OFF; manual workflow continues), and a daily checklist for the bursar.
5. Add a **dry-run mode** if missing: fetch provider transactions and show what would be created/matched without writing.
6. Verify: no live call when the switch is OFF; secrets never logged; reconciliation does not double count.

## Definition of done
All checks green, runbook written, a short report listing the docs differences found and fixed.
