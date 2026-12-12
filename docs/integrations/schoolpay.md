# SchoolPay integration notes

Status: **owner must paste the official SchoolPay API documentation and credentials details below before prompt 2.05.** Until then, build against the adapter interface and fixtures.

## What is publicly documented (verify against the school's official docs)
- SchoolPay offers a **Sync API (pull)**: `GET https://schoolpay.co.ug/paymentapi/AndroidRS/SyncSchoolTransactions/{schoolCode}/{transactionDate}/{requestHash}` where `requestHash = UPPERCASE(MD5(schoolCode + identifyingDate + password))`, and a date-range variant (max 31 days). Responses include `returnCode`, `returnMessage`, regular transactions and `supplementaryFeePayments` with fields such as `amount`, `paymentDateAndTime`, `schoolpayReceiptNumber`, `settlementBankCode`, `transactionCompletionStatus`.
- Each learner has a SchoolPay **student payment code**; parents pay via mobile money, banks, agents, app and web using that code.
- The password is secret: keep it server-side (encrypted setting), never in the browser, never in git.

## Design (see prompt 2.05)
Adapter `SchoolPayGateway` (pull sync on a schedule + "Sync now" button), a normaliser that maps provider rows to internal `PaymentIntent`s, idempotency on `schoolpayReceiptNumber`, unmatched payments to an **Exceptions queue**, manual CSV import fallback, and an optional inbound webhook endpoint only if SchoolPay documents one for this school.

## Paste official docs here
(Endpoints, field list, status codes, any webhook/callback spec, test credentials process)
