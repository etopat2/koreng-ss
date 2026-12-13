# Phase 1 route authorization matrix

This is the route-by-route map for application-defined routes in `routes/api.php` and `routes/web.php`. Public GET routes intentionally allow anonymous visitors. Every `/api/v1` endpoint is rate limited; protected endpoints require a valid Sanctum token and an active device. Controller policy/permission checks apply after authentication as listed below. Re-run `php artisan route:list --json` when routes change and update this document.

## API routes

| Method and route | Auth | Permission / scope |
|---|---|---|
| GET `/api/v1/health` | Public, API throttle | Health/version only |
| GET `/api/v1/settings/public` | Public, API throttle | Public settings allow-list only |
| POST `/api/v1/auth/login` | Public, login throttle | Generic failure response; login audit |
| POST `/api/v1/auth/password/forgot` | Public, login throttle | Email reset request; generic response |
| POST `/api/v1/auth/password/reset` | Public, login throttle | Signed reset token and validation |
| POST `/api/v1/uploads` | Sanctum + active device | `cms.edit`; school-scoped; allow-listed MIME and 20 MB cap |
| GET `/api/v1/cms/{type}/{id}/revisions` | Sanctum + active device | CMS view policy; school-scoped record |
| POST `/api/v1/cms/{type}/{id}/revisions/{revision}/restore` | Sanctum + active device | CMS edit policy; school-scoped record |
| POST `/api/v1/auth/logout`, `/api/v1/auth/change-password`, GET `/api/v1/me` | Sanctum + active device | Own account/device |
| GET/PUT `/api/v1/settings/{group}` | Sanctum + active device | Settings view/manage policy; registered group and key validation |
| GET/POST/PUT `/api/v1/settings/advanced/{collection}[/{id}]` | Sanctum + active device | Settings view/manage policy; allow-listed collections; school-scoped rows |
| POST `/api/v1/settings/grading-schemes/{scheme}/copy` | Sanctum + active device | Settings manage; source is school-scoped |
| PUT `/api/v1/settings/grading-schemes/{scheme}` | Sanctum + active device | Settings manage; copied scheme only |
| GET `/api/v1/audit` | Sanctum + active device | `audit.view`; school-scoped activity entries |
| GET/POST/PUT `/api/v1/academics/{collection}[/{id}]` | Sanctum + active device | Academic view/manage; allow-listed collection and school scope |
| GET/POST/PUT/DELETE `/api/v1/roles[/{role}]` | Sanctum + active device | `roles.manage`; protected Platform Owner role |
| GET/POST/PUT/DELETE `/api/v1/users[/{user}]` | Sanctum + active device | User policy (`users.view/manage`); school-scoped target |
| POST `/api/v1/users/import/preview`, `/api/v1/users/import`, `/api/v1/users/credential-slips` | Sanctum + active device | User manage policy; validated workbook and school scope |
| POST `/api/v1/users/{user}/reset-password` | Sanctum + active device | User manage policy; school-scoped target |
| GET `/api/v1/devices` | Sanctum + active device | Device management permission; school scope |
| POST `/api/v1/devices/{device}/revoke` | Sanctum + active device | Device management permission; school scope |
| POST `/api/v1/sync/push`, GET `/api/v1/sync/pull`, `/snapshot`, `/conflicts`, `/health`, POST `/conflicts/{id}/resolve` | Sanctum + active device + sync throttle | Collection handler policy and scope; health requires sync admin permission |

## Browser routes

| Method and route group | Auth | Authorization |
|---|---|---|
| GET public pages, sitemap, robots, news/vacancy/gallery details | Public | Published and public/consented content only |
| POST `/contact` | Public, 5/minute/IP | Validation, honeypot and storage; no public read route for enquiries |
| GET `/portal/{path?}` | Public shell | SPA guards screens by permissions; API remains authoritative |
| GET `/sw.js`, `/theme.css` | Public | Static app resources / public theme values |
| GET `/password/reset/{token}` | Public | Reset submission is separately token validated |
| GET `/_brand`, `/_styleguide` | Local/testing only | Returns 404 outside development/test |
| GET/PUT `/storage/{path}` (framework local-serving routes) | Framework filesystem middleware | Private disk URLs must never be used for public content; validate deployment storage disk and authorization before enabling private uploads |

## Review notes

- CSRF middleware protects browser session forms; Sanctum token API calls are not cookie-authenticated by the SPA. CORS remains Laravel's same-origin/default configuration; configure a strict allowed-origin list if the API is split onto another host.
- `SecurityHeaders` sets CSP, X-Content-Type-Options, Referrer-Policy, X-Frame-Options and Permissions-Policy. HSTS is emitted on HTTPS requests; production proxy trust and HTTPS redirect still need deployment verification.
- Run `php artisan route:list --json` to compare current routes. Framework/package routes are not application authorization decisions and are excluded from this application-owned table.
