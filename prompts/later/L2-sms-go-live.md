# Prompt L2 - SMS go-live (run only when you have Africa's Talking credentials)

**Before running:** create the Africa's Talking account (use its sandbox first), request the sender ID `KORENGSS`, and keep the API key private (type it into the app's SMS settings page, never into Codex or git).

## Do
1. Re-check the adapter against the current Africa's Talking SMS documentation (endpoint, headers, fields, sandbox host, response format, delivery-report callback format and any verification they offer). Fix differences and update the recorded fixtures/tests.
2. Verify the sandbox end to end from the UI: Test SMS, balance, a small bulk send, delivery reports arriving at the callback URL (use a tunnel such as ngrok or the staging server), failed-number handling.
3. Write `docs/runbooks/SMS_GO_LIVE.md`: sender ID registration status and what recipients see before approval, switching sandbox -> production, enabling Live, the first-week monitoring checklist (failures, cost, opt-outs), cost control (daily cap, price per segment), rollback (switch Live OFF; messages return to simulation).
4. Verify: no outbound request when Live is OFF; quiet hours and caps honoured; secrets never logged.

## Definition of done
All checks green, runbook written, short report of any provider differences found.
