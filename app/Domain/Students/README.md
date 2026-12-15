# Students domain

Student and guardian records use school-scoped ULIDs, soft deletes and version fields. Official admission numbers are assigned by the server on first accepted sync; offline drafts keep their ULID and display `Number pending` until the authoritative response arrives. Format is controlled by `students.admission_format` (`KSS/{YY}/{SEQ:4}` by default).

Identity fields are configured for manual review in sync. Student health, special-needs and discipline data are intentionally outside the general student collection and require a separately authorised sensitive collection before they are stored.
