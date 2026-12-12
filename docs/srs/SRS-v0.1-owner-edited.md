# Koreng Secondary School Digital Platform

**Software Requirements Specification (SRS) and Brand Foundation** KSS Management System (KSS-MIS) and Public Website · Version 0.1 (Draft for review) · 11 December 2026

| Item            | Detail                                                                                                                             |
|-----------------|------------------------------------------------------------------------------------------------------------------------------------|
| Product         | Koreng Secondary School School Management System, interlinked with the school public website                                       |
| Client          | Koreng Secondary School, Koreng Village, Koreng Parish, Kangole Sub-county, Bukedea District, Uganda                               |
| Document status | Draft v0.1 for owner review; structure follows ISO/IEC/IEEE 29148                                                                  |
| Priority scale  | **M** = Must (launch-critical), **S** = Should (high value), **C** = Could (desirable), **F** = Future (designed-for, built later) |
| ID convention   | FR-\<module\>-nn functional, NFR-\<area\>-nn non-functional, OFF-nn offline-first                                                  |

## 1. Introduction

### 1.1 Purpose

This document defines what the Koreng Secondary School (KSS) digital platform must do, the qualities it must have, and the brand it must express. It is the contract between the school (the problem owner) and the builder, and the baseline for design, estimation, testing and acceptance.

### 1.2 Product vision

*One platform that is the school's public face and its daily operating system, and that keeps working when the network does not.*

The platform has two linked halves that share one login system, one database and one brand:

1.  **Public website** that tells the Koreng story, markets the school, advertises vacancies and admissions, and publishes news, results and downloads.

2.  **School Management System (KSS-MIS)**, a secure portal for admissions, recruitment, academics, assessment and report cards, results publication, staff attendance, fees (including SchoolPay), learning materials, communication and reporting.

### 1.3 Scope

**In scope:** everything listed in sections 6 to 10, delivered as a single web application with PWA capabilities, offline-first behaviour and a UI-driven settings console.

**Out of scope for v1 (designed-for, not built):** full payroll and tax computation, accounting general ledger, native mobile apps, live video lessons, biometric hardware drivers, and boarding operations (kept behind a feature switch, see 6.15).

### 1.4 Definitions

| Term           | Meaning                                                                         |
|----------------|---------------------------------------------------------------------------------|
| PWA            | Progressive Web App: installable, works offline, runs from the browser          |
| Service Worker | Browser background script that caches the app and queues work while offline     |
| IndexedDB      | Browser database used to store data on the device                               |
| UCE / UNEB     | Uganda Certificate of Education / Uganda National Examinations Board            |
| LSC / CBC      | Lower Secondary Curriculum (competency-based) used in S.1 to S.4                |
| CA             | Continuous (school-based) Assessment                                            |
| EMIS           | Education Management Information System of the Ministry of Education and Sports |
| USE / UPE      | Universal Secondary Education / Universal Primary Education                     |
| DOS            | Director of Studies                                                             |
| BoG / PTA      | Board of Governors / Parent-Teacher Association                                 |
| MoMo           | Mobile Money (MTN, Airtel)                                                      |
| SchoolPay      | Third-party school fees collection and payment-notification service             |
| MoSCoW         | Priority scheme (Must, Should, Could, Future)                                   |

## 2. Background and what it means for the design

Koreng Secondary School was founded in 2017 as a community initiative to spare children long daily journeys to schools in neighbouring sub-counties. It was championed by Rev. Michael Okwakol, supported through Embrace Uganda and ACEM, and built through contributions from the three sister parishes of Koreng, Kamailuk and Kadacar. It started with S.1 and S.2 in rooms lent by Koreng Primary School, was halted by the March 2020 COVID-19 lockdown, resumed in 2024, and now teaches up to S.4 with a second UCE cohort, two blocks of two classrooms, offices and latrines.

The story shapes the platform in concrete ways:

| Observation                                                                | Design consequence                                                                                                 |
|----------------------------------------------------------------------------|--------------------------------------------------------------------------------------------------------------------|
| Rural location, intermittent connectivity and power                        | Offline-first PWA, small downloads, queued sync, no feature that needs a constant connection                       |
| Small staff who are teachers first and administrators second               | Very simple UI, guided workflows, everything configurable without a developer                                      |
| Community-funded and donor-supported (ACEM, Embrace Uganda, local leaders) | Sponsor and bursary tracking, transparent reporting, a "Friends and Partners" public page, donation call-to-action |
| A compelling founding story and strong local pride                         | Rich "Our Story", timeline, gallery and alumni pages that sell the school                                          |
| Parents with mixed device access (many feature phones)                     | SMS notifications, short result-check codes, mobile-first pages, optional USSD later                               |
| School grew from S.1/S.2 to S.4 and keeps growing                          | Classes, streams, subjects and fee structures must be configurable, not hard-coded                                 |
| 10 donated computers and a computer lab                                    | Lab PCs act as the main data-entry terminals; the app must run well on modest Windows/Linux PCs                    |

## 3. Brand identity: Koreng SS colours, typography and tone

This section answers the first request: derive the school colours and fonts from the logo and uniforms, so that the website, system, report cards, receipts and print materials look like one Koreng brand.

### 3.1 Logo analysis

The supplied logo is a crest with five meaningful parts:

- **Gable-house arch** with a red border and the school name in navy lettering curved over the top. The silhouette reads as a home or shelter: the school as the community's own house.

- **Four clasped hands** at the top of the triangle: the visual form of the motto, unity and community effort, which is how the school was actually built.

- **Red and black split oval with an apple resting on stacked books**: learning and teaching, with the red-black division echoing the school's bold, high-contrast identity.

- **Green hill and layered blue and green waves** at the base: the Teso landscape, growth, farming, and clean water (the borehole legacy).

- **Crimson ribbon with the motto "UNITY FOSTERS CHANGE"** in white capitals.

Sampled logo colours: ribbon crimson **\#EB2351**, warm red **\#EB4342**, grass green **\#00AF4A**, deep green **\#287638**, sky blue **\#3F99CB**, slate navy lettering **\#2A425A**, black and white.

**Observation on the asset:** the supplied logo is a low-resolution JPEG with a black background baked in. For printing, report cards and the website it must be re-drawn as a clean **SVG** (and PNG with transparency) with light-background, dark-background and single-colour variants. This is a Phase 0 deliverable (see section 12).

### 3.2 What the photos and uniforms show

From the supplied photographs: light sky-blue shirts for boys; light-blue or grey-blue blouses with navy pleated skirts and white knee socks for girls; **red** and **royal blue** T-shirts worn in large groups (likely houses, sports or class groups; to be confirmed); white shirts with green bottoms for the debate team at a public summit; **deep-red iron roofing** and brick walls on the school buildings; green plastic chairs and open-air tents at gatherings. Sky blue, red, navy and green therefore appear on both the crest and the daily life of the school, which makes this palette authentic rather than imposed.

### 3.3 Official palette

Colours are tuned from the logo and uniforms. Where the raw logo value fails accessibility on white, a deepened sibling is used for text and buttons, while the original value is kept for large graphics. Contrast ratios are measured against white.

| Role                | Name           | HEX                                 | Contrast on white | Source and usage                                                                                                   |
|---------------------|----------------|-------------------------------------|-------------------|--------------------------------------------------------------------------------------------------------------------|
| **Primary**         | Koreng Crimson | \#C8203F                            | 5.6:1             | Deepened ribbon red. Buttons, key links, active states, headings accents                                           |
| Primary (logo-true) | Ribbon Red     | \#EB2351                            | 4.3:1             | Logo, ribbons, large banners and illustrations only (not small text)                                               |
| **Secondary**       | Koreng Navy    | \#23405F                            | 10.7:1            | Crest lettering and navy skirts. Header, navigation, footer, table headers, body headings                          |
| **Accent 1**        | Learning Green | \#1E7A3C (deep) / \#00A04A (bright) | 5.4:1 / 3.4:1     | Hills in the crest. Success, "Present", "Paid", growth charts. Bright green for fills and charts, never small text |
| **Accent 2**        | Sky Blue       | \#3F99CB (fill) / \#1F6F9F (text)   | 3.2:1 / 5.5:1     | Light-blue uniform shirts and crest waves. Info states, links on dark backgrounds, highlights                      |
| Warm accent         | Coral          | \#EB4342                            | n/a               | Crest and red tees. Illustrations, badges, alerts needing warmth                                                   |
| Neutral dark        | Ink            | \#14202B                            | 16.5:1            | Body text                                                                                                          |
| Neutral mid         | Slate          | \#5B6B7A                            | 5.5:1             | Secondary text, captions                                                                                           |
| Surface             | Mist           | \#F4F7FA                            | n/a               | Page background                                                                                                    |
| Surface tint        | Sky Tint       | \#E6F2F9                            | n/a               | Cards, table zebra, info banners                                                                                   |
| Surface             | White          | \#FFFFFF                            | n/a               | Cards and print                                                                                                    |

**Semantic mapping:** success = Learning Green, warning = a deepened amber derived at build time for status only, danger = Coral on tint or Crimson, information = Sky Blue. House or club colours (red, royal blue, others) are configurable data, not part of the core palette.

**Usage ratio guidance (60-30-10):** about 60% white/Mist, 30% Navy and Sky tints, 10% Crimson with Green as supporting accent. Crimson is for action; Navy is for structure.

### 3.4 Typography

| Use                                                  | Font               | Weights       | Why                                                                                                                                                |
|------------------------------------------------------|--------------------|---------------|----------------------------------------------------------------------------------------------------------------------------------------------------|
| Headings, hero text, navigation                      | **Poppins**        | 600, 700      | Friendly geometric sans that echoes the rounded, confident lettering of the crest and the ribbon capitals; highly legible on small Android screens |
| Body, forms, tables, reports                         | **Source Sans 3**  | 400, 600, 700 | Excellent readability at small sizes, tabular figures for marks and money, full Latin coverage for local names                                     |
| Certificates, pull quotes, formal letters (optional) | **Source Serif 4** | 400, 600      | Adds a dignified tone to admission letters, certificates and the founders' message                                                                 |

All three are open-source (SIL OFL). **Fonts are self-hosted as subsetted WOFF2 files** and pre-cached by the service worker so they work offline and cost few kilobytes. The fallback stack is system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif, so a font failure never breaks the layout. Base size 16 px (never below 14 px), line height 1.5, scale 1.25.

### 3.5 Brand rules

- **Tagline / motto:** "Unity Fosters Change" (as on the crest). Additional website strapline suggestions, all editable in settings: "Rooted in Koreng. Growing together." and "A community's school, a community's future."

- **Logo use:** minimum width 24 mm print / 40 px screen; clear space equal to the height of the ribbon letters on all sides; never stretched, recoloured or placed on busy photography without a white or navy plate.

- **Imagery:** real photographs of Koreng pupils, classrooms, assemblies and community events (as supplied), warm and candid; avoid stock images of unrelated settings.

- **Voice:** warm, plain English, community-first, proud but humble; short sentences; Ateso greetings or phrases optional where the school wants them.

- **Design tokens:** colours, fonts, radius and logo are stored as theme tokens and edited from Settings, with an automatic contrast check that warns when a chosen colour fails accessibility.

:root{  
--kss-primary:#C8203F; --kss-primary-logo:#EB2351; --kss-secondary:#23405F;  
--kss-green:#1E7A3C; --kss-green-bright:#00A04A; --kss-sky:#3F99CB; --kss-sky-text:#1F6F9F;  
--kss-coral:#EB4342; --kss-ink:#14202B; --kss-slate:#5B6B7A;  
--kss-mist:#F4F7FA; --kss-sky-tint:#E6F2F9;  
--font-head:"Poppins",system-ui,sans-serif; --font-body:"Source Sans 3",system-ui,sans-serif;  
}

## 4. Overall description

### 4.1 Product perspective

One web application with three surfaces on one codebase and database:

- **Public site** (no login): fast, SEO-friendly, edited through a built-in CMS.

- **Portal** (login): role-based workspaces for staff, students and parents/guardians.

- **Admin and Settings console:** where non-technical administrators configure the school without a developer.

### 4.2 User classes

| Role                                             | Main needs                                                                              |
|--------------------------------------------------|-----------------------------------------------------------------------------------------|
| Visitor / prospective parent                     | Learn about the school, see fees and requirements, apply, view vacancies, check results |
| Applicant (student or staff)                     | Apply online, upload documents, track status                                            |
| Student                                          | View timetable, marks, report cards, materials, fees balance, notices                   |
| Parent / guardian / sponsor                      | Pay fees, see results, attendance and notices, receive SMS                              |
| Teacher / class teacher                          | Enter marks and attendance offline, upload materials, view class lists                  |
| Director of Studies                              | Assessment calendar, moderation, report approval, academic analytics                    |
| Headteacher / Deputy                             | Approvals, dashboards, recruitment decisions, publication control                       |
| Bursar / Accounts                                | Fee structures, invoices, receipts, SchoolPay reconciliation, arrears                   |
| Registrar / Secretary                            | Admissions, student and staff records, letters                                          |
| Librarian, Nurse/Matron, Store keeper (optional) | Resource, health and inventory registers                                                |
| BoG / PTA member                                 | Read-only dashboards and reports                                                        |
| School System Administrator                      | Users, roles, settings, backup, sync health (non-technical)                             |
| Platform owner (builder)                         | Deployment, updates, support, multi-school readiness                                    |

### 4.3 Operating environment

- Devices: low- to mid-range Android phones (Android 8+), school lab PCs (Windows/Linux, 4 GB RAM), tablets, and occasional iPhones.

- Browsers: current and previous two major versions of Chrome, Edge, Firefox, Samsung Internet and Safari.

- Network: frequently 2G/3G, high latency, long offline periods; solar or unreliable mains power.

### 4.4 Constraints

- Single developer with limited budget: prefer proven open-source frameworks and managed services with generous free or low-cost tiers.

- Must comply with the Uganda Data Protection and Privacy Act, 2019 and relevant Ministry of Education and UNEB requirements.

- SchoolPay and SMS integration depend on the providers' agreements, credentials and technical documentation.

### 4.5 Additional requirements

1.  The school is mainly a day school with a possible boarding section, provide an On/Off switch for boarding.

2.  Parents can receive SMS; many will not use the web portal daily. The SMS switch for On/Off under settings

3.  The school will own its data and domain (for example korengss.ac.ug or similar).

4.  Grading follows the Uganda lower-secondary framework (CA plus end-of-cycle UCE) but must be configurable for changes.

5.  Staff will accept a short training; the system must still be usable without it.

6.  The school will later have A level as well, so the implementation should include that.

## 5. Offline-first and PWA requirements

Offline-first means the **device is the primary place work happens** and the server is the place work is shared. A teacher must be able to open the app, enter a full class's marks, close the phone, and have everything synchronise later without thinking about it.

### 5.1 Architecture principles

1.  **Local first:** every read and write goes to an on-device database (IndexedDB) first; the network is an enhancement.

2.  **Sync in the background:** a queue of changes uploads when connectivity returns, with retries and back-off.

3.  **Small and incremental:** only changes (deltas) travel; large files are chunked and resumable.

4.  **Honest UI:** the user always sees what is saved on the device, what is synced, and what is waiting.

5.  **Least data on device:** each user only stores the data their role needs, encrypted at rest.

### 5.2 Requirements

- **OFF-01 (M)** The app shall be installable (web app manifest, icons from the school logo, offline start page) and launch with no connectivity after first load.

- **OFF-02 (M)** A service worker shall pre-cache the app shell, fonts, icons and core screens; updates install silently and prompt "Update ready, refresh when convenient".

- **OFF-03 (M)** All create, edit and delete actions for the offline-enabled modules (attendance, marks, students, admissions, fee receipts, notices, materials metadata) shall work offline and be stored in a durable local outbox.

- **OFF-04 (M)** Synchronisation shall be automatic when a connection is detected, resumable after interruption, and manually triggerable by a "Sync now" button.

- **OFF-05 (M)** A persistent status indicator shall show: Online, Offline, Syncing, Pending changes (count) and Last synced time, in plain language.

- **OFF-06 (M)** The system shall detect and resolve conflicts using: field-level merge by default, last-writer-wins for low-risk fields, and a visible review screen for high-risk fields (marks already approved, fee receipts, student identity). Nothing is silently lost; a change log retains overwritten values.

- **OFF-07 (M)** Financial receipts and report cards issued offline shall carry a device-generated unique number (device code plus sequence) so numbers never collide when synced.

- **OFF-08 (S)** Teachers shall be able to pre-download their classes, timetable and materials for a term ("Make available offline") with visible storage use.

- **OFF-09 (S)** File uploads (photos, documents, notes) shall queue offline, compress images on-device, and upload in resumable chunks.

- **OFF-10 (S)** The public website pages shall be cached so previously visited pages, the vacancies list and the admissions information remain readable offline.

- **OFF-11 (S)** A **Low-data mode** (default on for mobile data) shall defer large downloads, use compressed images and avoid auto-playing media.

- **OFF-12 (S)** Parents shall receive SMS alerts for fees, results and notices so critical information does not depend on app access.

- **OFF-13 (C)** Lab PCs shall support **school-LAN sync** through an optional local server (a mini-PC at school) that syncs to the cloud when internet is available, so that all staff share data even when the internet is down. The architecture shall allow this without redesign.

- **OFF-14 (M)** On-device data shall be encrypted or protected by app-level lock (PIN or biometrics where available), and be wiped on remote revocation or after repeated failed unlocks once the device next syncs.

- **OFF-15 (M)** The system shall degrade gracefully: screens requiring live data (for example SchoolPay verification, online payments, SMS sending) shall say so clearly and queue the request where possible.

- **OFF-16 (S)** Sync health shall be visible to administrators: devices, last sync, failed items, storage usage, with one-tap retry and guided fixes.

## 6. Functional requirements

Modules are listed in build order of dependency. Every module inherits the offline-first rules in section 5, the role-based access rules in 6.3, and the configurability principle in section 10.

### 6.1 Settings and Configuration Console (SET)

The heart of "usable by non-technical persons": nothing about the school is hard-coded.

- **FR-SET-01 (M)** A **first-run setup wizard** shall guide the administrator through school profile, logo, colours, academic year and terms, classes and streams, subjects, grading scheme, fee structure, first users, and SMS sender, with progress saved at each step and sensible Uganda defaults pre-filled.

- **FR-SET-02 (M)** **Branding settings:** school name, short name, logo (upload with automatic crop, resize and light/dark variants), favicon and app icon, tagline/motto, strapline, brand colours (with accessibility check), fonts from an approved list, letterhead and footer text, stamp and signature images.

- **FR-SET-03 (M)** **School profile:** addresses, phone numbers, email, map pin, social links, registration/centre numbers (for example UNEB centre number, EMIS number), opening hours, vision, mission, core values, history and motto.

- **FR-SET-04 (M)** **Academic calendar:** academic years, terms/semesters, term dates, holidays, exam windows, results release dates, and events; changes immediately drive the timetable, fees, attendance and website calendar.

- **FR-SET-05 (M)** **Academic structure:** levels (S.1 to S.6, extensible), streams, houses, subject lists per level (compulsory, elective, optional), subject codes, papers, pass marks and subject teachers.

- **FR-SET-06 (M)** **Grading and assessment engine:** define any number of grading schemes (marks to grade bands, descriptors, points, competency scales), assessment types (tests, assignments, projects, practicals, mid-term, end-of-term), weightings, aggregation rules (best-N subjects, divisions, CA/exam ratio), rounding, and which scheme applies per level and year.

- **FR-SET-07 (M)** **Fees configuration:** fee items (tuition, development, exams, uniform, boarding, others), per-class and per-term amounts, optional items, discounts, bursary types, penalty and instalment rules, receipt format and numbering, payment methods.

- **FR-SET-08 (M)** **Document templates:** report card, admission letter, offer letter, receipt, invoice, ID card, certificate, testimonial and clearance forms edited through a visual template editor with placeholders (for example {{student.name}}), preview and version history.

- **FR-SET-09 (M)** **Message templates and triggers:** SMS, email and in-app templates with placeholders and per-event on/off switches (fee reminder, results ready, absence alert, vacancy closing).

- **FR-SET-10 (M)** **Roles and permissions matrix** editable in the UI: tick which actions each role may perform; create custom roles.

- **FR-SET-11 (S)** **Workflow settings:** approval chains (for example marks -\> class teacher -\> DOS -\> Headteacher), required documents for applications, application form fields (add, remove, reorder, mark required), selection criteria and interview scoring rubrics.

- **FR-SET-12 (S)** **Feature toggles:** switch whole modules on or off (boarding, library, health, transport, alumni, donations) so the menu only shows what the school uses.

- **FR-SET-13 (S)** **Localisation:** English by default; label dictionary editable so Ateso or Luganda labels can be added without code; date, number and currency formats (UGX).

- **FR-SET-14 (S)** **Import/export of settings** as a file, and a "Reset to default" per section with confirmation.

- **FR-SET-15 (M)** Every settings change shall be audit-logged (who, when, old value, new value) and be reversible from history.

### 6.2 Public Website and CMS (WEB)

- **FR-WEB-01 (M)** Public pages: Home, About (story, vision, mission, motto, values), Our History timeline, Leadership (Board, Headteacher, DOS, PTA), Staff directory, Academics and subjects, Admissions, Fees information, Vacancies, News and Events, Gallery, Downloads, Results, Contact and Map, Friends and Partners, Support Koreng.

- **FR-WEB-02 (M)** A **block-based page editor** lets non-technical staff add and edit pages, headings, text, images, galleries, buttons, accordions, tables and embedded maps, with preview, scheduled publishing and revision history.

- **FR-WEB-03 (M)** **News and events** with categories, featured items, publish dates, and automatic display of upcoming events from the academic calendar.

- **FR-WEB-04 (M)** **Gallery** with albums; images compressed and auto-resized on upload, lazy-loaded, with optional captions and consent flag for images of minors.

- **FR-WEB-05 (M)** **Homepage sections** (hero with logo and tagline, key figures such as number of students and UCE performance, latest news, open vacancies, "Apply now", testimonials, partners) are rearrangeable and toggleable from settings.

- **FR-WEB-06 (M)** **Live links to the system:** online application forms, vacancy list and apply buttons, results checker, downloads of study materials marked public, and fee payment instructions are served from the same data.

- **FR-WEB-07 (S)** **Friends and Partners page** recognising ACEM, Embrace Uganda, the Ojilong family land gift, community leaders, donors and alumni with logos and stories, editable.

- **FR-WEB-08 (S)** **Support Koreng** page with donation and sponsorship options (MoMo and bank details, pledge form, "sponsor a child" with transparent reporting) and downloadable impact reports.

- **FR-WEB-09 (M)** SEO: clean URLs, meta titles and descriptions, sitemap, structured data for schools and job postings, social share cards using the logo.

- **FR-WEB-10 (M)** Performance: pages under 150 KB initial transfer where possible on mobile, image CDN or on-device resizing, and instant repeat loads from cache.

- **FR-WEB-11 (S)** Contact form, newsletter sign-up, WhatsApp click-to-chat button, and enquiry inbox with email/SMS notification to the secretary.

- **FR-WEB-12 (C)** Alumni network sign-up and class-of-year directory; testimonials moderation.

- **FR-WEB-13 (S)** Cookie/consent notice and privacy page generated from settings.

### 6.3 Identity, Roles and Access (IAM)

- **FR-IAM-01 (M)** Login by username or phone number and password, with optional one-time PIN by SMS; staff can use a short PIN for quick unlock on trusted devices.

- **FR-IAM-02 (M)** Role-based access control with data scoping (a teacher sees only their classes and subjects; a parent sees only linked children).

- **FR-IAM-03 (M)** Bulk user creation from spreadsheet; auto-generated credentials printed or sent by SMS; forced password change on first login.

- **FR-IAM-04 (M)** Parent accounts linked to one or more students by guardian phone number, supporting siblings.

- **FR-IAM-05 (M)** Password reset by SMS code or by administrator; account lock after repeated failures; device list with remote sign-out.

- **FR-IAM-06 (S)** Delegated and temporary access (acting DOS, relief teacher) with automatic expiry.

- **FR-IAM-07 (M)** Complete audit trail for logins, record changes, approvals, exports and settings.

### 6.4 Vacancies and Staff Recruitment (REC)

- **FR-REC-01 (M)** Create vacancies (title, department, subjects, qualifications, duties, terms, closing date, number of posts) with draft, approval and publish states; publishing places them on the website, the portal and optionally shares to WhatsApp and Facebook as a ready-made poster image.

- **FR-REC-02 (M)** Online staff application form with configurable fields and document uploads (CV, certificates, registration, referees, ID), saving drafts and working offline for field applicants with weak signal.

- **FR-REC-03 (M)** Automatic acknowledgement (screen and SMS/email), unique application number, and **status tracking** for applicants.

- **FR-REC-04 (M)** Screening pipeline: received, shortlisted, interview scheduled, interviewed, referee check, offered, accepted, appointed, rejected, with bulk actions and reasons.

- **FR-REC-05 (S)** **Interview panel scoring** with configurable rubrics, individual panelist scores, averages and ranking, with a printable interview summary.

- **FR-REC-06 (S)** Generate invitation, offer and regret letters from templates and send by SMS/email/print.

- **FR-REC-07 (S)** Convert an appointed applicant into a staff record with one click, carrying all documents and details.

- **FR-REC-08 (S)** Talent pool: keep unsuccessful but strong candidates for future vacancies with consent.

- **FR-REC-09 (C)** Onboarding checklist (documents, contract, ID, orientation) and probation tracking with reminders.

### 6.5 Student Admissions (ADM)

- **FR-ADM-01 (M)** **Admission calls:** define intakes by year and class (S.1 entry, S.2 and above transfers), seats available, requirements, deadlines, and application fee if any, published on the website.

- **FR-ADM-02 (M)** **Online application form** (configurable) capturing learner details, previous school and PLE/previous results, parent/guardian details, special needs, religion where relevant, and document uploads; works offline for use at lab PCs or by field staff; paper-form data entry screen for walk-in applicants.

- **FR-ADM-03 (M)** Application number, acknowledgement and status tracking by application number and phone number, with SMS updates.

- **FR-ADM-04 (M)** Review and selection workflow: screening, entrance test or interview scheduling (optional), scoring, merit lists, waiting list, admit/reject with remarks, and Headteacher approval.

- **FR-ADM-05 (M)** Generate **admission letters** with fee schedule, requirements list and reporting date; bulk print and SMS.

- **FR-ADM-06 (M)** On acceptance, create the **student record** and assign admission number (format configurable), class, stream and house; carry over all application data and documents.

- **FR-ADM-07 (S)** Admission analytics: applicants by source parish, gender, previous school and status, to support community outreach.

- **FR-ADM-08 (S)** Duplicate detection (name, date of birth, phone) with merge tool.

- **FR-ADM-09 (C)** Online confirmation of acceptance and payment of admission/first-term fees through SchoolPay.

### 6.6 Student Information (STU)

- **FR-STU-01 (M)** Student profile: admission number, names, sex, date of birth, photo, parish/village, religion (optional), previous school, class, stream, house, subject combinations, status (active, suspended, transferred, completed, withdrawn, deceased).

- **FR-STU-02 (M)** Guardians and contacts (multiple, with relationship, phone, occupation, sponsor flag) and emergency contact.

- **FR-STU-03 (M)** Class lists, bulk import/export in spreadsheet format, and bulk photo upload by admission number.

- **FR-STU-04 (M)** **Promotion and repeater management** at year end by rules (promote class, repeat, transfer), with a preview before commit and ability to undo.

- **FR-STU-05 (S)** Discipline and welfare notes, commendations, counselling referrals with restricted visibility.

- **FR-STU-06 (S)** Special needs and health alerts (kept private, role-restricted).

- **FR-STU-07 (S)** Student ID cards (QR/barcode) printable from template; student lookup by scanning the code with a phone camera.

- **FR-STU-08 (S)** Daily and per-lesson student attendance with absence SMS to guardians.

- **FR-STU-09 (S)** Transfer-out, leaving certificate and testimonial generation; alumni record created automatically on completion.

### 6.7 Staff Records and Attendance (STF)

- **FR-STF-01 (M)** Staff profile: names, photo, contact, role, department, qualifications, registration and teaching file numbers, subjects taught, employment type, start date, emergency contacts, uploaded documents.

- **FR-STF-02 (M)** **Staff attendance** by any mix of: self check-in/out from the app (with optional geofence to the school compound), QR scan at the gate or office, duty-master register, and manual entry by an authorised clerk; all work offline with device timestamps and tamper-evident logs.

- **FR-STF-03 (M)** Configurable working hours, late and early-departure rules, public holidays and weekend rules; automatic classification as present, late, absent, on leave, on duty or official duty.

- **FR-STF-04 (M)** Leave management: request, approval, balances, calendar, and substitute assignment.

- **FR-STF-05 (S)** **Lesson attendance** (teacher present in class) cross-checked with the timetable.

- **FR-STF-06 (S)** Attendance reports: daily, monthly, term; summaries per staff and department; export for the BoG and for salary processing.

- **FR-STF-07 (S)** Teaching load, duty roster (weekly duty teacher, supervision), and workload analytics.

- **FR-STF-08 (S)** Alerts to the Headteacher for patterns (repeated lateness, unplanned absence) with configurable thresholds.

- **FR-STF-09 (C)** Staff appraisal, professional development log and contract-expiry reminders.

- **FR-STF-10 (F)** Payroll with PAYE and NSSF is designed-for (hooks and fields present) but built in a later release.

### 6.8 Timetable and Academic Planning (ACA)

- **FR-ACA-01 (S)** Timetable builder by class, teacher and room with clash detection, periods and break configuration; printable and viewable offline.

- **FR-ACA-02 (S)** Scheme of work and lesson plan templates, submission and DOS review comments.

- **FR-ACA-03 (S)** Syllabus coverage tracker per subject and class.

- **FR-ACA-04 (C)** Auto-suggestion of timetable from teacher loads and constraints.

- **FR-ACA-05 (S)** Teacher-to-subject-to-class allocation per term with history.

### 6.9 Assessment Management and Marks Capture (ASM)

- **FR-ASM-01 (M)** DOS creates the **assessment calendar**: tests, assignments, projects, practicals, mid-terms and end-of-term exams, with maximum marks, weights, due dates and which classes and subjects they cover.

- **FR-ASM-02 (M)** **Marks entry grid** optimised for phone and lab PC: one tap to move between students, keyboard-friendly, instant validation (maximum, absent, excused, not marked), offline autosave, and pasting from a spreadsheet.

- **FR-ASM-03 (M)** Marksheet printing and import from a spreadsheet template for paper-first teachers.

- **FR-ASM-04 (M)** **Workflow and lock:** draft, submitted by teacher, moderated by DOS, approved, locked; unlocking requires a reason and is logged.

- **FR-ASM-05 (S)** Project and practical assessment with rubrics, evidence photo uploads and competency descriptors for the lower-secondary curriculum.

- **FR-ASM-06 (S)** Missing-marks tracker showing which teachers have not submitted, with automated reminders.

- **FR-ASM-07 (S)** Moderation tools: mark distribution charts, outlier flags, class averages and comparisons against previous terms.

- **FR-ASM-08 (C)** Question bank and simple online quizzes that can be taken offline and uploaded later.

- **FR-ASM-09 (S)** Exam administration: exam timetable, invigilation roster, candidate lists, seat/index number generation and attendance sheets.

- **FR-ASM-10 (S)** **UNEB candidate support:** candidate registration data export (names, dates of birth, subjects) in a form that eases submission to UNEB, and mock exam tracking for S.4.

### 6.10 Grading, Scoring and Report Cards (RPT)

- **FR-RPT-01 (M)** Compute subject scores, grades, points, aggregates, divisions, positions in class and stream, and overall averages automatically from approved marks by the configured scheme.

- **FR-RPT-02 (M)** **Report card generation** (individual and whole class) on the official template with crest, student photo, term summary, per-subject CA, exam and final scores, grade and descriptor, teacher initials, generic skills and competency comments, attendance summary, class teacher and Headteacher remarks, next term dates and fees balance (switchable).

- **FR-RPT-03 (M)** Comment bank for quick remarks with auto-suggestions based on performance bands, editable per student.

- **FR-RPT-04 (M)** Report cards export as PDF, batch print, and share by link, working offline for printing from the school PC.

- **FR-RPT-05 (M)** **Anti-forgery:** each report carries a QR code and short verification code; scanning checks authenticity online, and an offline signed digest allows basic verification without a connection.

- **FR-RPT-06 (S)** Option to withhold a report card until fees clearance, controlled by policy settings, with Headteacher override.

- **FR-RPT-07 (S)** Term-to-term and year-to-year progress charts per student and per class; broadsheet (master mark sheet) by class and level.

- **FR-RPT-08 (S)** Subject and teacher performance analysis for the DOS and BoG; gender and stream comparisons; UCE results analysis with grade distribution.

- **FR-RPT-09 (C)** Honour roll, most improved, and subject prize lists.

### 6.11 Results Publication (PUB)

- **FR-PUB-01 (M)** The Headteacher/DOS releases results per class, term and exam through a publish switch and optional scheduled time; nothing is visible to students or parents before release.

- **FR-PUB-02 (M)** **Results checker** on the website: student number plus a secure PIN or the parent's registered phone; shows the report card and can be printed or saved as PDF.

- **FR-PUB-03 (M)** Results by SMS: guardian receives a short summary or a link, with cost controls; students without smartphones can request results by SMS code.

- **FR-PUB-04 (S)** Public "UCE results and school achievements" page generated from approved data (aggregates only, no personal details without consent).

- **FR-PUB-05 (S)** Results embargo and fees clearance rules from settings; audit log of every view and print.

- **FR-PUB-06 (S)** Withdraw or correct a published result with a visible correction note and notification.

### 6.12 Fees, Payments and SchoolPay (FIN)

- **FR-FIN-01 (M)** Fee structures by class, term, student type (day/boarding), and optional items; automatic **invoice generation** for each student per term with carry-forward arrears.

- **FR-FIN-02 (M)** **Bursaries, scholarships and sponsors:** assign discounts or full sponsorship (for example ACEM-supported children), with sponsor records, sponsor statements and reports.

- **FR-FIN-03 (M)** **Payment capture** by cash, bank deposit slip, MoMo, SchoolPay and cheque, with receipt generation (auto-numbered, QR code, printable on thermal or A5), working offline.

- **FR-FIN-04 (M)** **SchoolPay integration endpoints** through an adapter module: (a) assign and store each student's SchoolPay payment code; (b) a secured inbound notification endpoint (for example POST /api/integrations/schoolpay/notify) that validates signature and amount, is idempotent, and posts the payment to the student's ledger; (c) a scheduled reconciliation pull by date range; (d) a manual CSV import fallback; (e) an exceptions queue for unmatched or duplicate payments. The exact contract shall follow SchoolPay's current technical documentation and the school's agreement.

- **FR-FIN-05 (M)** Student fee ledger with running balance, payment history, discounts, penalties and statement printing; guardian view of balance and payment instructions.

- **FR-FIN-06 (M)** Fee reminders (SMS/in-app) scheduled by rules; arrears lists by class, parish and guardian; instalment plans and promise-to-pay tracking.

- **FR-FIN-07 (M)** **Daily cash-up and banking reconciliation:** cashier summary per payment method, bank deposit matching and variance flags; day-close lock.

- **FR-FIN-08 (S)** **Gateway abstraction** so MTN MoMo, Airtel Money and bank APIs can be added later without changing core fee logic.

- **FR-FIN-09 (S)** Fee clearance certificates and exam-entry clearance automatically derived from balances and policy.

- **FR-FIN-10 (S)** Expenses and petty cash register with categories, approvals and attachments; income and expenditure statement, and budget vs actual for the BoG.

- **FR-FIN-11 (S)** USE/UPE capitation and grant tracking (receipts, usage, accountability reports).

- **FR-FIN-12 (C)** Refunds, reversals and write-offs with mandatory reasons and two-person approval.

- **FR-FIN-13 (M)** Financial records are immutable once posted; corrections are made by reversing entries, never by editing.

### 6.13 Learning Resources (LRN)

- **FR-LRN-01 (M)** Upload and organise **notes, past papers, schemes, marking guides, textbooks and videos** by level, subject, topic, year and type, with tags and search.

- **FR-LRN-02 (M)** Visibility controls: public, all students, specific class, specific teacher group; download tracking.

- **FR-LRN-03 (M)** "Save for offline" on student and teacher devices with storage meter; the computer lab can mirror a library cache.

- **FR-LRN-04 (S)** Past-paper bank for UCE (previous years) and school mock papers, with marking guides released on a teacher-controlled date.

- **FR-LRN-05 (S)** Assignments: teacher posts a task, students submit files or text (offline-queued), teacher marks and returns feedback; marks feed the CA record when approved.

- **FR-LRN-06 (S)** Compression and low-bandwidth variants (text-first, PDF optimised, audio-only for videos).

- **FR-LRN-07 (C)** Simple discussion/Q&A per subject, moderated by teachers.

- **FR-LRN-08 (C)** Library catalogue and book lending with overdue notices (see 6.15).

### 6.14 Communication (COM)

- **FR-COM-01 (M)** **Bulk SMS** to guardians, students, staff, a class, a parish or custom lists, using templates, balance display, cost estimate, delivery status and failed-message retry.

- **FR-COM-02 (M)** In-app notices and announcements by audience, with read receipts and expiry; also displayed on the website if marked public.

- **FR-COM-03 (M)** Event-triggered messages (admission, fees, results, absence, vacancy closing, leave decisions) per settings.

- **FR-COM-04 (S)** Email notifications and WhatsApp share links (click-to-send) for letters and posters.

- **FR-COM-05 (S)** Two-way enquiry inbox and parent-teacher messages with moderation and quiet hours.

- **FR-COM-06 (S)** Calendar subscriptions (term dates, exams, meetings) viewable offline.

- **FR-COM-07 (C)** Voice or USSD result and balance check for parents with no smartphone.

### 6.15 Optional modules behind feature switches (OPT)

- **FR-OPT-01 (C)** **Boarding:** dormitories, bed allocation, exeats, boarding fees and welfare logs.

- **FR-OPT-02 (C)** **Library:** catalogue, borrowing and returns, fines, stock-taking.

- **FR-OPT-03 (C)** **Health/sickbay:** visit log, referrals, first-aid stock, confidentiality controls.

- **FR-OPT-04 (C)** **Inventory and assets:** stores, scholastic materials, furniture, requisitions, donations received (for example items from partners), and depreciation-free asset register.

- **FR-OPT-05 (C)** **Transport,** **clubs and sports,** **houses and points,** **canteen,** and **alumni and donor CRM**.

- **FR-OPT-06 (C)** **Board and PTA workspace:** meeting calendar, minutes, resolutions, action tracker and document library.

### 6.16 Reporting, Dashboards and Compliance (REP)

- **FR-REP-01 (M)** Role-based dashboards: Headteacher (enrolment, attendance, collections, marks progress, vacancies), DOS (assessments, performance), Bursar (collections, arrears), Teachers (my classes), BoG (summary).

- **FR-REP-02 (M)** Standard reports with filters and export to PDF, Excel and CSV; scheduled reports to email.

- **FR-REP-03 (S)** **EMIS and Ministry returns:** enrolment, staffing and attendance exports shaped to the commonly requested formats, adjustable through templates.

- **FR-REP-04 (S)** Custom report builder (choose fields, filters, grouping) for non-technical users, saved and shareable by role.

- **FR-REP-05 (S)** **Data quality centre:** missing photos, duplicates, incomplete guardians, unscored subjects, with one-click fix lists.

- **FR-REP-06 (S)** Year-end and term-end **closing routines** with checklists; archives of closed years remain read-only and searchable.

## 7. Non-functional requirements

### 7.1 Usability for non-technical users

- **NFR-USE-01 (M)** Every task a teacher or clerk performs regularly shall take no more than five taps/clicks from the home screen; the home screen is role-specific with large "What do you want to do?" tiles.

- **NFR-USE-02 (M)** Plain-language labels and messages; no technical jargon or error codes shown to users (codes go to a "Details" drawer for support).

- **NFR-USE-03 (M)** Guided wizards for multi-step jobs (set up a term, enter marks, run reports, collect fees) with progress indicator and "save and continue later".

- **NFR-USE-04 (M)** Contextual help: tooltips, short how-to cards, a searchable help centre that works offline, and optional short video tutorials hosted locally.

- **NFR-USE-05 (S)** Undo for destructive actions where possible; confirmations spell out what will happen.

- **NFR-USE-06 (S)** Sample data mode so staff can practise without affecting real records.

- **NFR-USE-07 (M)** Mobile-first responsive layouts, touch targets of at least 44 px, readable on sunlight-bright screens (high contrast theme, optional large-text setting).

### 7.2 Accessibility

- **NFR-ACC-01 (M)** Meet WCAG 2.2 AA for public pages and core workflows: contrast, keyboard navigation, labels, focus order, alt text, and no colour-only meaning (status uses icon plus text).

- **NFR-ACC-02 (S)** Support for learners and staff with visual, hearing or motor impairments via text scaling and reduced-motion settings.

### 7.3 Performance and efficiency

- **NFR-PERF-01 (M)** First meaningful load of the portal under 5 seconds on a 3G connection after install; subsequent opens under 2 seconds from cache.

- **NFR-PERF-02 (M)** Offline screens respond in under 300 ms for lists up to 2,000 records (marks grid for a class of 80 in under 1 second).

- **NFR-PERF-03 (M)** Sync of a typical day's changes (100 to 500 records) completes in under 30 seconds on 3G; any single failed item never blocks the rest of the queue.

- **NFR-PERF-04 (S)** Total data used by an average teacher per term, excluding downloads they choose, under 20 MB.

- **NFR-PERF-05 (S)** Report cards for a class of 60 generated in under 60 seconds on a modest lab PC.

### 7.4 Reliability and availability

- **NFR-REL-01 (M)** The cloud service targets 99.5% monthly availability; because the app is offline-first, outages must not stop teaching or fee collection.

- **NFR-REL-02 (M)** No data loss on browser crash, battery failure or interrupted sync; transactions on the device are atomic.

- **NFR-REL-03 (M)** Automated daily backups with 30-day retention, weekly off-site backup, and a documented, tested restore procedure; administrators can download a full export (spreadsheets plus files) at any time.

- **NFR-REL-04 (S)** Self-healing sync: automatic repair of partial uploads and clear guidance when a device must re-sync from scratch.

### 7.5 Security

- **NFR-SEC-01 (M)** All traffic over HTTPS/TLS; passwords hashed with a modern algorithm; rate limiting and lockout against guessing.

- **NFR-SEC-02 (M)** Role-based access control enforced on the server (not only in the UI); row-level security so users can only fetch data they are entitled to.

- **NFR-SEC-03 (M)** On-device data protected with app lock and encryption at rest where the platform allows; remote revoke for lost devices (applies at next connection).

- **NFR-SEC-04 (M)** Input validation, output encoding, file-type and size checks, malware-safe handling of uploads, and protection against OWASP Top 10 risks.

- **NFR-SEC-05 (M)** Audit logs are append-only and visible to authorised roles; sensitive actions (grade changes after lock, fee reversals, exports) generate alerts.

- **NFR-SEC-06 (S)** Optional two-step verification (SMS or authenticator) for Headteacher, Bursar and administrators.

- **NFR-SEC-07 (M)** Secrets, API keys and SchoolPay credentials are stored encrypted, never exposed in the browser, and rotatable from the console.

### 7.6 Privacy and data protection

- **NFR-PRV-01 (M)** Comply with the Uganda Data Protection and Privacy Act, 2019: lawful purpose, minimal collection, consent records, data subject access and correction, retention rules.

- **NFR-PRV-02 (M)** Special care for children's data: photos of minors on public pages only with recorded guardian consent; results and fees never public by name.

- **NFR-PRV-03 (M)** Sensitive fields (health, special needs, discipline, counselling, applicants' documents) have restricted visibility and are excluded from general exports.

- **NFR-PRV-04 (S)** Retention policy engine: applicants not admitted and unsuccessful candidates purged or anonymised after a configurable period.

- **NFR-PRV-05 (S)** Privacy notice and consent text editable in settings.

### 7.7 Maintainability, portability and scalability

- **NFR-MNT-01 (M)** Modular architecture with clear module boundaries, automated tests for grading, fees and sync logic, and CI/CD with staged releases.

- **NFR-MNT-02 (M)** Database migrations are versioned; the offline client migrates its local schema safely on update without data loss.

- **NFR-MNT-03 (S)** **Multi-school ready:** data model carries a school identifier so the same platform can later serve other community schools, each with its own branding and settings, without code changes.

- **NFR-MNT-04 (S)** Open standards for export (CSV, XLSX, PDF, JSON) to avoid lock-in; documented API for integrations.

- **NFR-MNT-05 (S)** Observability: error tracking, usage analytics (privacy-respecting, no ad trackers), sync metrics and uptime monitoring with alerts to the owner.

- **NFR-SCL-01 (S)** Designed for at least 1,500 learners, 100 staff and 10 years of records on modest infrastructure, with room to grow.

### 7.8 Localisation and environment

- **NFR-LOC-01 (M)** Dates in day-month-year, currency in UGX with thousands separators, East Africa Time, Ugandan phone number formats (+256), and local school terms.

- **NFR-LOC-02 (S)** Content structure allows translation into Ateso and other local languages; right-to-left support is not required.

- **NFR-ENV-01 (S)** Works well on solar-powered, low-spec devices: low CPU use, minimal background activity, and battery-friendly sync scheduling.

## 8. Data and integration requirements

### 8.1 Core data entities

School, Branding and Settings, Academic Year, Term, Level, Class, Stream, House, Subject, Paper, Grading Scheme, Assessment, Assessment Result, Report Card, Student, Guardian, Sponsor, Application (student), Admission Intake, Staff, Role, Permission, Vacancy, Job Application, Interview Score, Attendance (student and staff), Leave Request, Timetable Slot, Fee Item, Fee Structure, Invoice, Payment, Receipt, Ledger Entry, Expense, Message, Notice, Resource, Assignment, Web Page, News Post, Album, Audit Entry, Device and Sync Log.

All records carry: unique identifier generated on the device (so offline creation never collides), created and updated timestamps, created-by and device identifiers, version number, soft-delete flag, and school identifier.

### 8.2 Integration requirements

| ID     | Integration                                                              | Purpose                                                                        | Priority                    |
|--------|--------------------------------------------------------------------------|--------------------------------------------------------------------------------|-----------------------------|
| INT-01 | **SchoolPay**                                                            | Student payment codes, inbound payment notifications, reconciliation           | M                           |
| INT-02 | **SMS gateway** (a local aggregator such as Africa's Talking or similar) | Bulk and event SMS, delivery reports, balance                                  | M                           |
| INT-03 | **MTN MoMo and Airtel Money APIs**                                       | Direct mobile money collections and confirmations                              | S (via gateway abstraction) |
| INT-04 | **Email service**                                                        | Letters, receipts, reports, password reset                                     | S                           |
| INT-05 | **WhatsApp click-to-chat links**                                         | Sharing posters, vacancies and notices without a paid API                      | S                           |
| INT-06 | **Google Maps/OpenStreetMap embed**                                      | Location on the website                                                        | S                           |
| INT-07 | **Cloud storage / CDN**                                                  | Files, images, backups                                                         | M                           |
| INT-08 | **Spreadsheet import/export**                                            | Migration from existing paper/Excel records; Ministry and UNEB exports         | M                           |
| INT-09 | **UNEB / EMIS formats**                                                  | Candidate registration and returns exports (file-based, no direct API assumed) | S                           |
| INT-10 | **Social links** (Facebook, YouTube, X)                                  | Share buttons and feeds on the website                                         | C                           |
| INT-11 | **Biometric/RFID devices**                                               | Staff attendance hardware                                                      | F                           |

### 8.3 Data migration and onboarding

- **DAT-01 (M)** Import tools with downloadable templates, validation with row-level error reports, and dry-run preview for: students, guardians, staff, subjects, historical marks, fee balances and opening balances.

- **DAT-02 (S)** Capture of existing paper registers through fast data-entry screens; photo capture and compression from phone camera.

- **DAT-03 (S)** Legacy results archive: import past term results (2017 to 2020 and 2024 onward) so that transcripts and alumni records are complete.

## 9. Overall security and governance model

- **Role model:** least privilege; no shared logins; sensitive actions require the right role and are logged.

- **Four-eyes rules (configurable):** grade unlock, fee reversal, bursary approval and data export above a size threshold require a second approver.

- **Device governance:** trusted device registration, remote sign-out, and a clear process for lost devices.

- **Data ownership:** the school owns its data and can export everything; the platform owner acts as processor under a written agreement.

- **Business continuity:** documented procedures for outages (paper fallback forms that mirror digital screens, later back-entered), backup recovery, and key-person risk for a single developer (documentation, runbooks, and a second trained support person at school).

## 10. Configuration matrix: what administrators can change from the UI

| Area             | Examples of settings editable without a developer                                                            | Role        |
|------------------|--------------------------------------------------------------------------------------------------------------|-------------|
| Brand            | Logo, crest variants, colours, fonts from approved list, taglines, letterhead, stamps and signatures         | Admin       |
| Website          | Pages, menus, homepage sections, news, gallery, partners, donation text, social links, contact details, SEO  | Web editor  |
| Calendar         | Years, terms, holidays, exam dates, events, result release dates                                             | DOS / Admin |
| Academics        | Levels, streams, houses, subjects, papers, teachers, timetable periods                                       | DOS         |
| Assessment       | Assessment types, weights, CA/exam ratios, grading schemes, descriptors, aggregation and ranking rules       | DOS         |
| Reports          | Report card, certificate and letter templates, remarks bank, withholding rules                               | DOS / Head  |
| Admissions       | Intakes, form fields, required documents, selection rules, letter templates                                  | Registrar   |
| Recruitment      | Vacancy forms, fields, rubrics, interview criteria, letters                                                  | Head / HR   |
| Staff attendance | Working hours, lateness rules, geofence, check-in methods, leave types                                       | Head / HR   |
| Fees             | Items, amounts, discounts, instalments, penalties, receipt numbering, payment methods, SchoolPay credentials | Bursar      |
| Communication    | SMS sender ID, templates, triggers, quiet hours, notice categories                                           | Admin       |
| Security         | Roles, permissions, password rules, two-step verification, session length, retention                         | Admin       |
| Modules          | Turn optional modules on or off                                                                              | Admin       |
| Data             | Imports, exports, backups, archiving, year-end closing                                                       | Admin       |
| Language         | Label dictionary, date and number formats                                                                    | Admin       |

Design rule: **if a school official could reasonably ask "can we change that?", the answer must be "yes, from Settings"**. Hard-coded values are allowed only for legal or security constants.

## 11. Recommended technical approach (non-binding)

This section guides estimation; the final stack is confirmed at design time.

| Layer                   | Recommendation                                                                                                                                          | Reason                                                      |
|-------------------------|---------------------------------------------------------------------------------------------------------------------------------------------------------|-------------------------------------------------------------|
| Front end               | TypeScript with a component framework (for example React/Next.js), Tailwind-style design tokens from section 3                                          | One codebase for site and portal, strong PWA tooling        |
| PWA and caching         | Service worker via Workbox, precached app shell, runtime caching for pages and media                                                                    | Reliable offline start and updates                          |
| Local database and sync | IndexedDB through a sync-capable layer (for example Dexie or RxDB with a replication protocol), outbox queue, device-generated UUIDs, field-level merge | Offline-first by design, tested conflict handling           |
| Back end                | PostgreSQL with row-level security (for example Supabase or equivalent), server functions for SchoolPay webhooks, SMS, PDF generation                   | Fast delivery for a solo builder, built-in auth and storage |
| Files and media         | Object storage with image optimisation and resumable uploads                                                                                            | Large photos and documents on weak links                    |
| PDFs and prints         | Client-side PDF generation for offline printing plus server-side batch generation                                                                       | Report cards and receipts work without a connection         |
| Hosting                 | Managed hosting with a global CDN, plus a regional edge where possible; optional on-premises mini-server for school LAN (OFF-13)                        | Speed and resilience                                        |
| Quality                 | Automated unit tests for grading, fees, sync; end-to-end tests of offline scenarios using throttled and disconnected browsers                           | The highest-risk logic is tested every release              |

## 12. Delivery plan and release roadmap

Durations are indicative for a solo builder and depend on content, access to the school and third-party onboarding. Uganda's school year normally runs in three terms (roughly February to May, June to August, and September to December), so releases are timed to be useful on day one of the next term.

| Phase                              | Focus                                       | Key deliverables                                                                                                       | Indicative timing                                     |
|------------------------------------|---------------------------------------------|------------------------------------------------------------------------------------------------------------------------|-------------------------------------------------------|
| **0. Discovery and brand**         | Confirm requirements, brand assets, content | Approved SRS, SVG logo set, design tokens, wireframes, content inventory, SchoolPay and SMS onboarding started         | 2 to 3 weeks                                          |
| **1. Foundations and public face** | Core platform and website                   | PWA shell, offline sync core, settings console and wizard, IAM, public website with CMS, news, gallery, vacancies page | 5 to 6 weeks                                          |
| **2. Admissions and money**        | Get students in and fees collected          | Student admissions, student records, import tools, fee structures, receipts, SchoolPay endpoints, SMS                  | 5 to 6 weeks (target: live before Term 1 intake)      |
| **3. Academics**                   | Assessment to report card                   | Assessment calendar, marks grid, moderation, grading engine, report cards, results publication and checker             | 6 to 8 weeks (target: before first end-of-term exams) |
| **4. People and resources**        | Staff and learning                          | Recruitment pipeline, staff records and attendance, leave, learning materials library, assignments                     | 5 to 6 weeks                                          |
| **5. Insight and extras**          | Reporting and optional modules              | Dashboards, EMIS/UNEB exports, report builder, data quality centre, optional modules by demand                         | Ongoing                                               |

**Release approach:** pilot with one class and a few teachers each time; run paper and digital in parallel for one cycle; collect feedback through an in-app button; ship small updates frequently.

**Acceptance criteria for go-live (summary):**

1.  A teacher completes a full marks entry for a class while in airplane mode, reconnects, and all data syncs without loss or duplicates.

2.  A bursar records payments offline and via a SchoolPay test notification; balances, receipts and ledgers reconcile to the shilling.

3.  A non-technical administrator changes logo, colours, tagline, a grading scheme and a fee amount from Settings and sees every page and document update accordingly.

4.  A visitor on a low-end phone over 3G can load the home page, view vacancies and submit an application.

5.  Report cards for a full class print correctly with working QR verification.

6.  Backup restore has been demonstrated end to end.

## 13. Risks, assumptions and open questions

### 13.1 Key risks

| Risk                                           | Impact | Mitigation                                                                                                             |
|------------------------------------------------|--------|------------------------------------------------------------------------------------------------------------------------|
| Sync conflicts corrupt marks or receipts       | High   | Locking after approval, immutable financial ledger, field-level merge, conflict review screen, heavy automated testing |
| Low adoption by staff                          | High   | Role-based simple home screens, short training, paper-mirroring forms, champion teacher per department                 |
| Third-party delays (SchoolPay, SMS onboarding) | Medium | Start in Phase 0, adapter pattern, manual CSV import fallback                                                          |
| Single-developer dependency                    | Medium | Documentation, runbooks, automated deployment, second support person trained at school                                 |
| Data privacy breach involving minors           | High   | Row-level security, minimal public data, consent records, audit, staff training                                        |
| Hardware and power limits                      | Medium | Lightweight client, battery-friendly sync, optional LAN server, paper fallback                                         |
| Scope growth                                   | Medium | MoSCoW priorities, feature toggles, phased roadmap                                                                     |
| Curriculum or grading changes                  | Medium | Grading engine fully configurable, versioned schemes per year                                                          |

### 13.2 Open questions for the school

1.  Does Koreng SS offer **boarding**, or is it a day school only? (Controls module 6.15.)

It also has boarding section in form of hostel students.

2.  Which **grading scheme and report card format** is currently used for S.1 to S.4, and who approves a new design?

Use or have like 3 grading systems and 4 report formats that are in line with Ugandan style or commonly used for secondary schools in Uganda. Users can choose from the available options.

3.  What are the **houses, clubs or colours** worn in the red and royal-blue T-shirts?

Not sure yet, but include a house, clubs, and color configurations module to manage T-shirts.

4.  Is a **domain name** already owned? Who will be the registered school contact for it?

The domain is not yet registered, I will be the registered school contact for it, Etomet Patrick, +256773959039, etomet2patrick@gmail.com

5.  Has the school an **existing SchoolPay account** and school code, and which SMS sender name should be registered?

The school already has an existing SchoolPay account and school code. You can recommend an SMS sender name for the school.

6.  Which **devices** exist today (number of lab PCs working, teachers with smartphones), and is there a stable internet source at the school (dongle, hotspot, none)?

The school currently has 10 PCs, and all teachers have smartphones with personal data on phones via ISP prepaid plans. No hotspot yet. The PCs in office use dongle, but plans are under way for hotspot.

7.  Who will be the **System Administrator** and a backup administrator on site?

I will still be the Systems and backup administrator.

8.  Which **legacy records** (2017 to 2020, 2024 onward) exist in digital form, and in what format?

The legacy records 2024 onwards are students academic records, fees payment records, staff lists, and are available in word documents and excel formats. Although the formats can be redesigned to fit the system requirement in preparation for import.

9.  Are **photographs of learners** cleared for public use, and who gives consent?

They are cleared for public use.

10. Which **languages** (English, Ateso) should the public site offer at launch?

The public site should use English at lauch.

## Appendix A. Request-to-module traceability

| Your requirement                                    | Covered by                                                                                                                                                                                                                                                                                                 |
|-----------------------------------------------------|------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------|
| School website that sells the school                | 6.2 Public Website and CMS, section 3 Brand                                                                                                                                                                                                                                                                |
| Advertisement for student and staff vacancies       | 6.2, 6.4, 6.5                                                                                                                                                                                                                                                                                              |
| Applications for staff and students                 | 6.4, 6.5                                                                                                                                                                                                                                                                                                   |
| Admissions management                               | 6.5, 6.6                                                                                                                                                                                                                                                                                                   |
| Staff recruitment management                        | 6.4                                                                                                                                                                                                                                                                                                        |
| Assessment (tests, projects, exams) management      | 6.9                                                                                                                                                                                                                                                                                                        |
| Grade capturing, scoring and report creation        | 6.9, 6.10                                                                                                                                                                                                                                                                                                  |
| Results publication                                 | 6.11                                                                                                                                                                                                                                                                                                       |
| Staff attendance management                         | 6.7                                                                                                                                                                                                                                                                                                        |
| School fees collection incl. SchoolPay endpoints    | 6.12, INT-01                                                                                                                                                                                                                                                                                               |
| Study materials (notes, past papers)                | 6.13                                                                                                                                                                                                                                                                                                       |
| Web-based, PWA, offline-first                       | Section 5, NFR-PERF, NFR-REL                                                                                                                                                                                                                                                                               |
| Usable by non-technical persons, configurable in UI | 6.1, section 7.1, section 10                                                                                                                                                                                                                                                                               |
| **Added by analysis**                               | Roles and audit (6.3), student records and promotion (6.6), timetable (6.8), communication and SMS (6.14), sponsor and bursary tracking (6.12), reporting and EMIS (6.16), data migration (8.3), backup and restore (7.4), privacy for minors (7.6), optional modules (6.15), multi-school readiness (7.7) |
