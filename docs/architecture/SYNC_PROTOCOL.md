# Sync Protocol (client IndexedDB <-> Laravel)

Goal: staff can work for days offline, then converge safely. Prefer simple, auditable rules over clever ones.

## 1. Collections and the registry
A **collection** is a syncable model (e.g. `news_posts`, `students`, `marks`). Each is declared once in `config/sync.php`:
```php
'news_posts' => [
  'model' => NewsPost::class, 'handler' => NewsPostSyncHandler::class,
  'strategy' => 'lww_fields',            // see section 5
  'scope' => NewsPostScope::class,       // which rows a user may pull
  'permissions' => ['read' => 'cms.view', 'write' => 'cms.edit'],
  'sensitive' => false,                  // true => payload encrypted at rest on device
  'fields' => [ 'title' => 'string', 'body' => 'text', ... ],  // synced fields only
  'indexes' => ['updated_at', 'status'], // Dexie indexes
]
```
`php artisan sync:registry` generates `resources/js/portal/core/sync/registry.generated.ts` (collection names, field lists, indexes). CI fails if it is stale.

## 2. Record envelope
```json
{ "id":"01J...", "collection":"news_posts", "data":{...}, "version":7,
  "updated_at":"2026-12-11T10:15:30Z", "deleted_at":null,
  "fm": {"title":"1765448130123.0003.dev9", "body":"..."} }
```
`fm` = per-field **hybrid logical clock** (HLC) stamps `wallMs.counter.deviceId`. Ordering: compare wallMs, then counter, then deviceId.

## 3. Push (device -> server)
`POST /api/v1/sync/push`
```json
{ "device_id":"...", "client_time":"...", "mutations":[
  {"mid":"01J...", "collection":"news_posts", "record_id":"01J...", "op":"update",
   "fields":{"title":"New title"}, "hlc":{"title":"1765448130123.0001.dev9"}, "base_version":6} ] }
```
Response per mutation: `applied | merged | duplicate | conflict | rejected` with the authoritative record (or reason in plain language). Rules:
- **Idempotent**: `sync_mutations` unique `(device_id, mid)`; replays return `duplicate` with the stored result.
- **Ordered**: client sends oldest first; the server processes in order inside a DB transaction per mutation (not per batch) so one failure never blocks the rest.
- **Authorised**: collection permission + Policy + scope checked per mutation. Failures return `rejected` with `reason_code` (e.g. `locked`, `forbidden`, `invalid`).
- **Clock skew**: server computes `skew = server_now - client_time` and adjusts the HLC wall times used for comparison; device clocks that are wildly wrong (> 24 h) get a visible warning.
- Every applied change appends a row to `sync_changes` (see 4).

## 4. Pull (server -> device)
`GET /api/v1/sync/pull?cursor=<seq>&limit=500`
- `sync_changes(seq bigint auto-increment, school_id, collection, record_id, op, version, changed_at)`.
- Server returns the **latest state** of each changed record the user may see (dedupe by record, highest seq), `next_cursor`, `has_more`, `server_time`.
- Records leaving a user's scope are sent as `evict` so they disappear locally (and are removed from the outbox if never synced).
- **Bootstrap**: first sync (or after "Reset local data") uses `GET /api/v1/sync/snapshot?collection=...&page=...` in compact pages, collection by collection, with progress (e.g. "Downloading students 1,200 / 1,350"). Resumable by page token.
- Pull is cheap: no changes returns a tiny JSON with the same cursor.

## 5. Conflict strategies (per collection)
| Strategy | Used for | Behaviour |
|---|---|---|
| `lww_fields` | news, notices, settings drafts, most records | Field-level last-writer-wins by HLC; non-overlapping field edits merge; overwritten values kept in activity log |
| `append_only` | payments, ledger entries, attendance events, audit | Creates only; corrections are new reversing rows; duplicates detected by `mid`/natural key |
| `locked_after_approval` | marks, approved results, report cards | Edits allowed only while status is draft/submitted; once approved the server rejects with `locked` and the client shows "Ask the DOS to unlock" |
| `server_authoritative` | receipt numbers, user accounts, roles, fee invoices | Client may propose; server assigns canonical values and returns them |
| `manual_review` | student identity fields (name, DOB, admission no.), guardian phone | Concurrent edits to the same field create a `sync_conflicts` row; an authorised user chooses a value in the Conflict Inbox |

## 6. Outbox on the device
Table `outbox(mid, collection, record_id, op, fields, hlc, base_version, created_at, attempts, last_error, status)`.
- Local write transaction: update the record row (`_dirty=1`) and insert/coalesce the outbox entry (coalesce consecutive updates of the same record into one mutation).
- Sync loop: push FIFO in batches of <= 50, then pull. Backoff 5s -> 5m with jitter. Triggers: `online` event, app focus, 60 s timer when online and dirty, manual "Sync now", after login.
- **Metered-data mode** (setting, default ON for mobile data): pause large file uploads unless on Wi-Fi/dongle or the user taps "Upload now".
- After N=8 failed attempts an item becomes `stuck` with a plain-language explanation and a "Fix or discard" screen; nothing is silently dropped.
- Status store exposes: `state (offline|online|syncing|error)`, `pending count`, `lastSyncedAt`, `stuck count`.

## 7. Files and photos
Separate `uploads` queue. Images compressed on-device (max ~1600 px, WebP/JPEG 0.75) before queueing. Uploads are chunked/resumable (Phase 2+; Phase 1 may use single request with retry). The record references the media ULID; the UI shows the local blob until the server URL is known.

## 8. Auth, PIN lock and device control
- Login online -> server issues a device token and returns the user, roles, permissions, settings snapshot and the first sync scope.
- The token is stored in IndexedDB **encrypted** with a key derived from the user's PIN (WebCrypto PBKDF2 + AES-GCM). The PIN never leaves the device. 5 wrong PINs -> require online password login.
- App lock after configurable idle time (default 5 min) and on app start; offline users unlock with the PIN and continue working.
- Server may revoke a device. On the next contact it answers `401 device_revoked`; the client shows a notice, attempts a final push of pending work, then wipes local data after the user acknowledges (or immediately if nothing is pending).
- Sensitive collections (`sensitive: true`) store payloads AES-GCM encrypted in IndexedDB; only id/updated_at stay indexable.

## 9. Testing requirements for sync
- Unit: HLC ordering, field merge, outbox coalescing, backoff, idempotent replay.
- Feature (Pest): push/pull for each strategy, scope eviction, locked rejection, skew handling, duplicate `mid`.
- E2E (Playwright): create offline -> reconnect -> appears on a second device; conflicting edits on two devices; revoked device; metered mode.
- Property-style test: random interleavings of two devices' edits always converge to the same state on server and both clients.
