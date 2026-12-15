# Changelog

## v0.1.1 — release candidate work (not tagged)

- Schedule the local database and storage backup command daily at 02:30 in the configured application timezone; document off-site-copy setup and a witnessed isolated MySQL restore procedure.
- Add production HTTP/proxy/CORS/CSP deployment checklist and a three-staff usability session script.
- Re-audit documents and record NFR items that remain partial. This is not a release-ready tag: required full verification, production checks, owner review and the clean release gate remain outstanding.

## v0.1.0 — Phase 1 foundations

This release brings the Koreng Secondary School website and initial staff portal foundations together:

- School tenancy, configurable settings, academic structure, grading defaults, roles, permissions and audit history.
- Vue portal shell, PWA install support, device PIN lock, local-first news/notices and sync centre foundations.
- Public school pages, news, vacancies, gallery, downloads and a CMS editor with scheduled publishing and revisions.
- Setup wizard, brand and school settings, academic configuration, feature switches, role and user administration.
- Phase 1 coverage, authorization and backup/restore runbooks.

Phase 1 remains a pilot foundation. Admissions, fees, assessment/reporting, staff operations and several advanced offline workflows are scheduled for later phases. Production acceptance requires a real-phone offline drill, a production-host backup restore, verified school data and a security/performance review of the deployed environment.
