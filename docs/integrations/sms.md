# SMS integration notes (Uganda)

**Provider chosen: Africa's Talking** (widely used in East Africa, documented REST API, supports Uganda MTN/Airtel/other networks, delivery reports, sandbox). The code uses an adapter interface so another Ugandan provider (e.g. EgoSMS) can be added later without touching business logic.

## API shape (verify against current provider docs at go-live)
`POST https://api.africastalking.com/version1/messaging` with header `apiKey: <key>` and form fields `username`, `to` (comma-separated +256 numbers), `message`, `from` (registered sender ID), optional `bulkSMSMode=1`, `enqueue=1`. Sandbox uses a sandbox host and a sandbox username/key. Delivery reports are posted to a callback URL you configure.

## Uganda specifics
- Alphanumeric sender IDs must be **pre-registered with the operators** (MTN especially); expect roughly 3 weeks. Until registered, messages may be sent from a generic sender or fail on some networks. Recommended ID: `KORENGSS` (max 11 characters).
- Respect quiet hours and avoid sending at night; keep messages short (160 GSM-7 characters per segment; Unicode shrinks it to 70).
- Respect the Data Protection and Privacy Act 2019: purpose-limited messages, an opt-out list, no sensitive details (full marks) in SMS.

## Modes
`sms.enabled` (module visible) and `sms.live_enabled` (real sending). Live OFF = simulation: messages are queued and shown in the outbox as "Not sent - live SMS is off". Going live requires credentials, a readiness check, a successful test SMS to the admin's own number and password re-entry. Details in prompt 2.06 and `prompts/later/L2-sms-go-live.md`.

Prompt 1.17 records staff messages in the tenant-scoped outbox, encrypts offline SMS requests in the device database, applies the Uganda number/quiet-hours/opt-out/daily-cap checks, and records delivery updates only when the configured secret is presented. A Test SMS is an explicit, administrator-only provider request to the administrator's saved phone; regular messages never contact the provider while live sending is off. Africa's Talking's current setup guidance still requires an account, API key and registered sender ID; confirm callback authentication and sender registration with the provider before live use.
