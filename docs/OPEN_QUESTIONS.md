# Open questions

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
