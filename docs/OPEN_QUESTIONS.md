# Open questions for school leadership

- Confirm the official admission number format and whether the yearly sequence restarts each calendar year. The current default is `KSS/{YY}/{SEQ:4}` and the counter is per school and year.
- Confirm which student fields may be collected as consent flags and which guardians can approve photo use. Until confirmed, the system records optional flags and does not publish learner photos by default.
- The class T-shirt colour is derived from the assigned class's colour in the current academic structure. Leadership should confirm whether colours vary by term or academic year; the current student class assignment points to one class record.
- The learner import template uses the current generic student and primary guardian columns. A source copy of the school's 2024+ spreadsheets was not available in the workspace, so the legacy mapping controls let an administrator map source headings to the supported fields.
- The promotion undo period defaults to 24 hours and is configurable from 1 to 72 hours. Confirm whether this window fits the school's approval practice.
- Promotion, group membership and status changes have server APIs and audit/history records. Confirm which of these tasks should also be available to teachers offline before broadening the client permissions.
- Confirm the admissions calendar, seat counts, application fee policy, reporting dates and required documents for each intake before publishing a live call. Fee amounts are displayed only; the application does not collect a payment.
- Confirm which applicant details and document types are required and whether special-needs information should be collected at first application or later in a private staff conversation. Applicant file uploads and SMS/email acknowledgements remain follow-up work; current acknowledgement is on screen and public status lookup uses application number plus guardian phone.
- Confirm the school-approved scoring rubric and whether Deputy Headteacher or another named role may approve offers. The seeded rubric is academic readiness (50), communication (25), and curiosity/interest (25); only `admissions.approve` can issue an offer.
- Confirm whether applicants should be able to accept offers or join a waiting list online. Current public status checking is read-only; staff make decisions in the portal.
