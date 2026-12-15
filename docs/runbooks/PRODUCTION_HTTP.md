# Production HTTP and proxy checklist

Complete this with the hosting provider before exposing the app publicly. The local XAMPP setup is not evidence of production HTTPS, proxy trust or cross-origin behavior.

## HTTPS

- [ ] Serve the public site and portal only over HTTPS; redirect HTTP at the edge and set `APP_URL` to the canonical HTTPS origin.
- [ ] Install and renew a valid certificate; check the full chain and expiry alert.
- [ ] Confirm the application emits HSTS only when the request is securely served. Add `includeSubDomains` only after every subdomain is HTTPS-ready; preload requires a separate owner decision.
- [ ] Set secure, HTTP-only session cookies and an appropriate SameSite policy for the deployment's login flow.

## Reverse proxy

- [ ] Identify the exact load balancer/proxy IP ranges. Configure Laravel to trust only those addresses and only the headers that proxy overwrites (`X-Forwarded-For`, `X-Forwarded-Proto`, `X-Forwarded-Host`). Do not trust arbitrary internet clients' forwarded headers.
- [ ] Verify generated canonical URLs, redirects, secure-cookie behavior and HSTS through the proxy, including an HTTP request with a forged `X-Forwarded-Proto: https` from an untrusted client.
- [ ] Preserve the client IP at the trusted edge so login, public form and sync rate limits use the intended source address.

## CORS and origins

The SPA and API are same-origin in the current deployment. Keep CORS disabled unless a separate trusted frontend origin is required. If it is required, allow only exact HTTPS origins, the minimum methods/headers, and credentials only when necessary. Never combine wildcard origins with credentials. Verify preflight and denied-origin requests in staging.

## Content Security Policy

`SecurityHeaders` currently permits inline script and style because the portal Blade shell contains inline boot scripts and the app uses inline styles. Treat CSP as a baseline, not a strict policy. Before removing `unsafe-inline`, inventory Blade templates, Vite/PWA output and style attributes, then deploy a nonce or stable hash strategy and check reports in staging. Do not copy a nonce from an untrusted request header. Keep `object-src 'none'`, `base-uri 'self'` and restrictive `frame-ancestors`.

## Release checks

- [ ] Scan dependency advisories and secrets before release; remediate or record accepted exceptions.
- [ ] Check login, password reset, public forms, file upload, PWA install/update, offline unlock and sync through the production-like origin.
- [ ] Review proxy and CSP logs after a staging pilot. Do not put credentials, student data or session tokens into diagnostic reports.
- [ ] Record the origin, proxy ranges, TLS owner, CSP policy, CORS decision and reviewer/date in the deployment record.
