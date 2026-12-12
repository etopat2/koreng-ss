# SchoolPay integration notes

**Status: deferred go-live.** Phase 2 builds the whole structure and UI settings, but the integration stays OFF (`schoolpay.live_enabled=false`). Until the owner switches it on, the bursar records SchoolPay payments manually after confirming them (payment method "SchoolPay (manually confirmed)" with the SchoolPay receipt/transaction number, channel and date/time).

## What is publicly documented (verify against the school's official docs before going live)
- SchoolPay offers a **Sync API (pull)**: `GET https://schoolpay.co.ug/paymentapi/AndroidRS/SyncSchoolTransactions/{schoolCode}/{transactionDate}/{requestHash}` where `requestHash = UPPERCASE(MD5(schoolCode + identifyingDate + password))`, plus a date-range variant (max 31 days). Responses include `returnCode`, `returnMessage`, transactions and `supplementaryFeePayments` with fields such as `amount`, `paymentDateAndTime`, `schoolpayReceiptNumber`, `settlementBankCode`, `transactionCompletionStatus`.
- Each learner has a SchoolPay **student payment code**; parents pay via mobile money, banks, agents, app and web using that code.
- The API password is secret: encrypted setting, write-only in the UI, never in the browser, logs or git.

## Design (prompt 2.05)
`PaymentGateway` interface, `SchoolPayGateway` (live, dormant), `SchoolPaySimulator` (non-production demo/testing), manual workflow (always available). Reconciliation matches provider transactions to manual entries by receipt/transaction number (then by student + amount + date window) so nothing is counted twice. Unmatched items go to an Exceptions queue.

## Settings (all in the UI, Settings > Integrations > SchoolPay)
Live switch, school code, API password, base URL (default from the docs, editable), sync interval, look-back days, Test connection, readiness checklist.

## To paste before the go-live prompt (`prompts/later/L1-schoolpay-go-live.md`)
Official endpoint list, field definitions, status codes, any webhook/callback spec, sandbox/test process.
