# SchoolPay integration notes

**Status: foundation implemented; go-live remains guarded.** Prompt 1.17 provides UI settings, a dormant pull gateway, simulator, and read-only provider transaction staging. The integration stays OFF (`schoolpay.live_enabled=false`) until an administrator completes readiness, successfully tests the connection, and confirms with their password. Until then, the bursar records SchoolPay payments manually after confirming them (payment method "SchoolPay (manually confirmed)" with the SchoolPay receipt/transaction number, channel and date/time).

## What is publicly documented (verify against the school's official docs before going live)
- SchoolPay offers a **Sync API (pull)**. For date ranges the documented route is `GET https://schoolpay.co.ug/paymentapi/AndroidRS/SchoolRangeTransactions/{schoolCode}/{fromDate}/{toDate}/{requestHash}` (maximum 31 calendar days), where `requestHash = UPPERCASE(MD5(schoolCode + fromDate + password))`. The single-date route is `.../SyncSchoolTransactions/{schoolCode}/{transactionDate}/{requestHash}`. Responses include `returnCode`, `transactions` and `supplementaryFeePayments`, with fields such as `amount`, `paymentDateAndTime`, `schoolpayReceiptNumber`, `studentPaymentCode`, `settlementBankCode` and `transactionCompletionStatus`.
- Each learner has a SchoolPay **student payment code**; parents pay via mobile money, banks, agents, app and web using that code.
- The API password is secret: encrypted setting, write-only in the UI, never in the browser, logs or git.

## Design (prompt 2.05)
`PaymentGateway` interface, `SchoolPayGateway` (live, dormant), `SchoolPaySimulator` (non-production demo/testing), manual workflow (always available). Reconciliation matches provider transactions to manual entries by receipt/transaction number (then by student + amount + date window) so nothing is counted twice. Unmatched items go to an Exceptions queue.

Prompt 1.17 records regular and supplementary transactions in the read-only `provider_transactions` staging table. It does not post to the fees ledger or reconcile manual payments; those consumers remain in prompt 2.05. The public API description and range hash above were checked against [SchoolPay's Sync API documentation](https://schoolpay.co.ug/apidocumentation) on 2026-12-14. Confirm the school's assigned account fields and endpoint access with SchoolPay before enabling live sync.

## Settings (all in the UI, Settings > Integrations > SchoolPay)
Live switch, school code, API password, base URL (default from the docs, editable), sync interval, look-back days, Test connection, readiness checklist.

## To paste before the go-live prompt (`prompts/later/L1-schoolpay-go-live.md`)
Official endpoint list, field definitions, status codes, any webhook/callback spec, sandbox/test process.
