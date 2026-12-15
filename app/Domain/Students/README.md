# Students domain

Student and guardian records use school-scoped ULIDs, soft deletes and version fields. Official admission numbers are assigned by the server on first accepted sync; offline drafts keep their ULID and display `Number pending` until the authoritative response arrives. Format is controlled by `students.admission_format` (`KSS/{YY}/{SEQ:4}` by default).

Identity fields are configured for manual review in sync. Student health, special-needs and discipline data are intentionally outside the general student collection and require a separately authorised sensitive collection before they are stored.

The current API includes scoped list/profile reads, group rolls and assignment, status changes with reasons, promotion preview/commit/undo, and a separate sensitive-record endpoint. Imports accept CSV/XLS/XLSX, show a row preview first, then queue commits and expose progress/report downloads. Completed batches discard the raw source rows and retain the processing report.

Phase 2 follow-up work remains for the full guardian editing experience, class/house/club roll screens, bulk photo processing, duplicate merge review, full profile editing for every field, and a client promotion/status wizard. The 2024 school spreadsheets were not present, so the downloadable template is generic and legacy source headings are mapped in the preview UI.
