# Open questions for school leadership

- Confirm the official admission number format and whether the yearly sequence restarts each calendar year. The current default is `KSS/{YY}/{SEQ:4}` and the counter is per school and year.
- Confirm which student fields may be collected as consent flags and which guardians can approve photo use. Until confirmed, the system records optional flags and does not publish learner photos by default.
- The class T-shirt colour is derived from the assigned class's colour in the current academic structure. Leadership should confirm whether colours vary by term or academic year; the current student class assignment points to one class record.
- The learner import template uses the current generic student and primary guardian columns. A source copy of the school's 2024+ spreadsheets was not available in the workspace, so the legacy mapping controls let an administrator map source headings to the supported fields.
- The promotion undo period defaults to 24 hours and is configurable from 1 to 72 hours. Confirm whether this window fits the school's approval practice.
- Promotion, group membership and status changes have server APIs and audit/history records. Confirm which of these tasks should also be available to teachers offline before broadening the client permissions.
