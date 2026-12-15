# Open questions

## Identity baseline (Prompt 1.05)

- User account linkage columns are nullable until staff, student, and guardian modules define their primary records. Add foreign keys and lifecycle rules with those modules.
- Password reset by email uses Laravel's configured mail transport; set up and verify school mail delivery before enabling it for users. SMS reset remains a later integration.
- Demo-role accounts are created only in local/staging and have random passwords plus forced password change. Provide credentials through a secure local fixture workflow if staff need to sign into demos.
- Teacher class/subject and parent linked-child scopes await the academic and guardian relationship tables; `DataScope` currently enforces school scope only.
- Credential slips identify the account and require the administrator to hand over the temporary password separately; confirm whether the school wants printable temporary passwords or SMS delivery when communication is available.
- Existing development databases created before the ULID user migration need a one-time reset/rebuild. Do not run `migrate:fresh` against any database containing data.

## Tooling baseline (Prompt 1.01)

- The initial package versions are pinned in `composer.lock` and `package-lock.json`. Several Laravel 13 integrations have moved to newer major versions than older project examples; Excel uses maatwebsite/excel 4.0.7, which is the compatible release selected for the current Laravel/PHP toolchain. Confirm package upgrades through the lockfiles rather than floating version ranges.
- SchoolPay, SMS, and backup provider credentials and endpoints are intentionally empty in `.env.example`. Confirm the schoolÃ¢â‚¬â„¢s provider accounts and production values before enabling live integrations.
- Larastan excludes the intentionally unused `BelongsToSchool` trait stub until the first syncable model adopts it; keep its analysis enabled once that model exists.
- `npm audit` reported moderate advisories in the current dependency tree during installation. Recheck them when selecting a production deployment date and update within compatible ranges.

## Brand baseline (Prompt 1.02)

- The dynamic brand settings currently use global `settings` rows with no `school_id`; confirm whether branding should be per school once multi-school tenancy is introduced.
- Brand colors are validated as six-digit hex before being emitted from `/theme.css`. The owner should confirm whether future admin color changes should be restricted to the supplied palette or allow any accessible color pair.

## Design system baseline (Prompt 1.03)

- The first component pass uses a local fake sync provider; connect it to the outbox and Sync Centre when those modules are built.
- The data table virtualizes after 500 rows. Photo compression targets 1 MB and 1600 px; validate those defaults against photos from lower-cost Android phones.
- High-contrast and large-text toggles currently demonstrate local CSS modes only. Confirm whether staff preferences should persist per device or account.

## Tenancy and settings baseline (Prompt 1.04)

- The single school is resolved from `KSS_SCHOOL_ID` when configured, or from the first seeded school otherwise. Set the ID explicitly before adding a second school.
- `G3` principal and subsidiary percentage bands are editable starter values because the grading reference specifies point mappings but leaves percentage boundaries for confirmation with the Director of Studies and current UNEB guidance.
- The academic year seeder uses the current calendar year and creates three terms without dates. Confirm the school’s academic calendar dates and naming convention before production use.
- The initial permission seed assigns settings and audit abilities to the System Administrator and read-only settings/audit access to the Headteacher. Confirm the final role matrix with school leadership.
- There is no Settings editor screen in this foundation prompt. The protected API and typed registry are ready for the later portal module.

## Portal shell and offline login baseline (Prompt 1.06)

- The portal shell currently exposes only destinations with a built screen; unbuilt modules remain hidden until their screens are available. Confirm the initial home tiles and navigation order with school staff as portal modules arrive.
- The PIN protects a device-local encrypted Sanctum token and session snapshot using PBKDF2 and AES-GCM. Confirm the school’s preferred idle-lock default and whether a remote device revocation should erase cached school records after any pending outbox work is uploaded; the outbox is not connected yet.
- Login PIN setup is required after online sign-in. Offline work and lock/unlock are enabled, but data-entry workflows remain dependent on later module and sync work.

## Sync server baseline (Prompt 1.07)

- Sync change cursors use a single database auto-increment sequence. Confirm whether production should keep one global sequence or move to a per-school sequence before multi-school scale-up.
- The first server collections are `news_posts` and `notices`; their access currently uses the CMS permission and school scope. Define audience-specific notice visibility when student and guardian links are available.
- The clock warning threshold is 24 hours as specified; field clocks are adjusted by the device's latest reported skew. Confirm whether field clocks should be capped or rejected after prolonged device offline periods.
- `sync:prune` retains old changes until every known school device cursor has passed them. Confirm a retention policy for inactive devices that never report another cursor.
- Conflict review is implemented for collections configured with `manual_review`; the current CMS collections use field-level last-writer-wins.

## Sync client baseline (Prompt 1.08)

- The first offline repositories are news posts and notices. Other collections need an explicit client registry entry and offline workflow before they are added to the local database.
- Large uploads pause when the browser reports data saver or cellular access; the initial threshold is 1 MB. Confirm a suitable Uganda mobile-data threshold and whether staff should be able to override it in settings.
- Queued uploads use a single `POST /api/v1/uploads` request. Confirm the school media retention and download access rules before enabling cover photos in production; chunked uploads are deferred.
- Reset downloaded data currently preserves the device sign-in and clears local sync records only after unsynced changes and queued uploads are cleared. Confirm whether reset should also offer device sign-out.
- Conflict choices are sent to the existing server resolver (`client` or `server`) and require an online connection. The local conflict card shows both values when the server provides them.

## Settings console baseline (Prompt 1.09)

- Brand assets in the first editor are configured by URL. Confirm whether administrators should upload through the media library or use URL references, and which crop presets are required for crest, horizontal logo, favicon, signature and stamp.
- Academic years, terms, level, stream, subject, A-Level combination and general calendar-event records are editable. Confirm event fields (audience, publication, location and school-day impact) before other modules consume them.
- Settings pages cache the last loaded settings group for offline viewing. Saving requires the API connection; unsaved edits remain in the open form and are not queued to sync.
- Brand colour editing exposes the approved theme token slots and warns on primary-text contrast. Confirm whether users should be able to edit semantic tint tokens or only the primary, navy and success palette.
- The settings audit API returns the last 50 entries per page; filters cover settings group, user ID and date range. Confirm any additional retention or export needs.

## Advanced settings console baseline (Prompt 1.10)

- House and club records can be created and edited, and house crest values are URL references. Confirm required crest image upload/crop variants and the initial house names, colours and club list with school leadership.
- Colour-set usage counts display zero until learner/class assignment tables are introduced. Confirm whether class colour uniqueness should be enforced when that module arrives.
- Grading schemes support copy-on-edit with versioned copied rows and band editing. Published-result usage tracking does not exist yet, so the UI preserves seeded and prior schemes by only editing copies. Confirm how a scheme copy should be assigned to a named academic year after published results are available.
- Report formats are seeded and selectable by level and year, and the previews use sample learner data. Confirm the report layout choices and comments with the Director of Studies; learner-linked print output comes with the reporting module.
- The setup wizard persists its current step and skipped optional steps in school settings. The fees step is an explicit placeholder until the fees console is built. Confirm when setup should be considered complete if fees remain skipped.
- SMS regular messages are stored in the outbox and do not contact the provider while live sending is off. An explicit administrator Test SMS is the exception: it sends only to the administrator's saved phone and is required before the guarded live switch can be enabled. Confirm the owner-approved phone number before testing with real credentials.

## Public website baseline (Prompt 1.11)

- The public CMS tables and starter pages are seeded from documented facts. Confirm the formal vision, mission, values, admissions dates and requirements, fee schedule, leadership names, staff directory, current events, downloads and vacancy details before publishing them; the site marks unknown statements as pending or asks families to contact the office.
- No school photographs were present in the repository. Homepage and gallery slots use labelled placeholders until approved image files are added. Prompt 1.15 adds upload re-encoding and responsive variants, but the CMS picker/source-set workflow still needs follow-up.
- Public enquiry email goes to `school.secretary_email` when configured, falling back to `school.email`. Confirm the secretary contact and retention period for enquiry records. SMS enquiry alerts are not sent until the SMS notification adapter and its live-mode rules are connected.
- The sitemap and canonical tags use the registered `school.website_domain` when configured and fall back to `APP_URL`; confirm the registered domain before launch.
- Starter public copy is English. Add approved Ateso translations when the school has reviewed them.
- The local XAMPP database previously had a `devices`-table migration-history mismatch. Rechecked during Prompt 1.15: `php artisan migrate --force` completed and applied the pending public-form migration. Keep watching migration status if the local database is recreated or restored from an older dump.
# Prompt 1.12 CMS assumptions

- CMS revisions store full record snapshots for pages, news stories, vacancies, and other syncable CMS rows. Restoring a page revision uses the online revision API, then creates a new sync change for all devices.
- Vacancy approval uses the existing `cms.publish` permission. Vacancy department, subjects, qualifications, duties, number of posts, terms, and application instructions are stored in the vacancy `data` JSON until the recruitment module adds dedicated fields.
- Public gallery images require both the photo `is_public` switch and `consent_public=true`; the per-photo public switch defaults on, while consent remains off until a staff member confirms it. Prompt 1.15 applies the same explicit consent check to news cover images.
- Uploaded documents are queued and stored through the existing private sync upload service. Prompt 1.15 adds public/private download delivery and expiring signed links; durable CMS picker/publishing integration still needs follow-up.

## Phase 1 QA and release assumptions

- `kss:backup` retention defaults to 30 days and can be changed with `KSS_BACKUP_RETENTION_DAYS`. Confirm the school's retention schedule, encryption-at-rest needs and off-site backup destination before production.
- MySQL restore requires the `mysql` client on the server (or XAMPP PATH) and has only been verified by the automated SQLite round trip so far. The owner must witness a restore against a separate MySQL database before live use.
- Baseline CSP permits inline scripts/styles because the current Blade shell uses inline code. Tighten it with nonces/hashes after checking all Blade pages and Vite/PWA behavior on the deployed host.
- The initial Phase 1 coverage report treats modules scheduled for later phases as deferred; confirm the release gate with the school before any public production launch.
- `kss:demo-seed` generates demo staff with random credentials and marks them to change password. Confirm whether a separate, private staging credential handoff is wanted.

## Prompt 1.14 design and offline dashboard assumptions

- The Home dashboard reads academic years, terms and events from the local settings cache. Calendar progress is intentionally absent until the device has downloaded those settings at least once; confirm whether the first-run setup should fetch the calendar automatically.
- No approved offline help article set exists yet. The current workspace help panel gives keyboard and support guidance; confirm the article content and owners before adding a role-aware offline help library/tour.
- The scorecard records sub-4 ratings for several screens and tracks them as open work. Confirm whether Settings overview/brand/calendar should be finished under a dedicated 1.14 follow-up or included in the shared settings redesign work in Prompt 1.16.

## Prompt 1.15 public website assumptions

- `docs/assets/photos` is absent and the repository contains only brand marks, not real school photos. The hero and gallery keep a clear placeholder until the owner supplies approved school images and their captions/permissions.
- Confirm the registered public domain, homepage section order, approved public figures, current event categories, and whether public updates should include SMS alerts when the SMS module is configured.
- Newsletter double opt-in is email-based. Confirm the sender identity and whether a privacy contact address should be shown on the public privacy page.
- The support form records an expression of interest only; the school must provide approved payment details and published impact reports through the CMS before public donations or payment links are enabled.
- The current PHP 8.5 Herd build has no GD JPEG/WebP encoder. Image processing uses FFmpeg when available and keeps originals private; confirm FFmpeg is present on the deployed host or install a maintained PHP image encoder there.
- Private download links expire after 30 minutes. Confirm that this window and the public/private classification meet the school's document access policy.

## Prompt 1.16 settings completion assumptions

- SET-07 fees configuration is intentionally deferred to Phase 2.03. No ledger or fee schedule is created by the setup guide.
- Class colour uniqueness is a school setting and defaults to warning-only; administrators can enable strict uniqueness for the same academic year. Confirm whether duplicate colours should be forbidden by default.
- The assessment configuration is descriptive, versioned settings data; marks calculation and approved-mark protections remain in Phase 3.03.
- Label dictionary values are stored for future use; the complete UI/public localisation runtime is not wired. Confirm whether Uganda English labels need translations in any additional languages.
- Class-teacher assignment is represented as a nullable user link. Confirm role eligibility/assignment policy when the staff-class allocation workflow arrives in Phase 3.01.

## Prompt 1.17 integrations assumptions

- Confirm the school's Africa's Talking account, approved sender ID, provider username, API key, Uganda pricing and delivery-report authentication format before live SMS. The delivery-report endpoint currently expects the configured shared secret in `X-Delivery-Secret`; confirm that this can be configured on the provider callback.
- Confirm which staff roles can enter approved recipient lists, quiet hours and opt-outs. Bulk audience selection and automatic event delivery remain follow-up work; SMS is not automatically sent from news/notices or later module events yet.
- Confirm the administrator's saved phone number and permission for explicit test sends. Normal outbox traffic remains simulation-only until readiness, successful test and password-confirmed live activation.
- Confirm the school's SchoolPay school code, API password, account access and supported production endpoint with SchoolPay. The integration currently stages provider records only; matching student payment codes and ledger reconciliation depend on prompt 2.05.
- The readiness screen requires a recent local backup file before enabling either live connector. Confirm whether production should use a different backup-health check and off-site backup policy before go-live.
