# KSS Design System (portal + public site)

Principle: **calm, clear, proud**. The interface should feel like a well-run school office: ordered, friendly, never cluttered. Build every screen from these rules; do not improvise styles.

## 1. Foundations
- 4 px spacing grid (4, 8, 12, 16, 24, 32, 48, 64). Content max width 1280 px (portal) / 1200 px (public). Gutters 16 px mobile, 24 px desktop.
- Radius: inputs/buttons 10, cards 14, feature panels 24, pills full. Shadows soft and navy-tinted: `0 1px 2px rgba(35,64,95,.06), 0 4px 16px rgba(35,64,95,.08)`.
- Motion: 120-200 ms ease-out for hover/press/overlays; no decorative animation; respect `prefers-reduced-motion`.
- Icons: `lucide-vue-next`, 20 px default, 1.75 stroke. Icon always paired with a text label for primary actions.
- Focus: 3 px ring `--kss-sky` with 2 px offset, always visible. Touch targets >= 44 px. WCAG 2.2 AA minimum.
- Dark mode is out of scope for v1; provide a **High-contrast / Large text** toggle (user setting) using the same tokens.

## 2. Portal layout
- **Desktop (>= 1024 px)**: left sidebar 264 px (`navy-900`, crest mark + school short name at top, grouped nav with icons, collapsible groups, active item = gold left bar + white text), top bar 64 px (page title + breadcrumb, global search `Ctrl/Cmd+K`, **SyncBadge**, notifications, user menu), content on `mist`. Sidebar items depend on permissions and feature switches (boarding/SMS hidden when off).
- **Mobile (< 768 px)**: top bar (title, SyncBadge, menu) + **bottom tab bar** (Home, the user's 3 most-used areas, More). Primary action as a floating button. Tables become card lists. Dialogs become bottom sheets.
- **Home** = role-specific "What do you want to do?" grid of large tiles (icon, label, one-line help, count badge). Teachers: Take attendance, Enter marks, My classes, Upload notes. Bursar: Record payment, Fees today, Arrears. Head: Approvals, School at a glance, Publish results. Admin: Settings, Users, Sync health.
- Page anatomy: title row (title, short helper text, primary action) -> filters/search -> content -> sticky action bar on forms.
- **OfflineBanner** (slim, below top bar): "You are offline. Your work is saved on this device." Gold tint, dismissible per session, returns on state change.

## 3. Components (build in `resources/js/portal/ui/`, document at `/portal/_styleguide` in dev)
Button (primary crimson, secondary navy outline, ghost, danger, loading, icon-only with tooltip), Input, Textarea, Select, Combobox (searchable), DateInput (native-friendly, dd/mm/yyyy display), PhoneInput (+256), MoneyInput (UGX, thousands separators), Switch, Checkbox, RadioCards, FormField (label above, hint, inline error), Card, StatCard, Badge/StatusPill (icon + text, never colour alone), Tabs, Stepper (wizard), Modal, BottomSheet, Drawer, ConfirmDialog (destructive actions require typing the item name), Toast (with Undo), Callout (info/success/warning/danger), EmptyState (SunRays illustration + clear next action), Skeleton, DataTable (sort, search, filters, column toggle, sticky header, row actions, bulk select, card mode on mobile, virtual scroll > 500 rows, export), Pagination, Breadcrumb, Avatar, FileUpload (camera capture, on-device compression, progress, queued state), HelpTip (popover with plain help), SyncBadge, ConflictCard, InstallPrompt, UpdatePrompt, PinPad (big numeric keypad for lock screen).
**SyncBadge states** (icon + text + colour): Offline (slate, "Offline - 12 waiting"), Syncing (sky, spinner), Up to date (green check, "Synced 2 min ago"), Needs attention (crimson, "3 items need help" -> opens Sync Centre).

## 4. Patterns
- **Forms**: single column, labels above, required marked in words ("Required"), inline validation on blur, plain-language errors ("Please enter a phone number like 0772 123 456"). Drafts auto-save locally; leaving a dirty form asks first.
- **Wizards**: <= 7 steps, progress stepper, "Save and continue later", review step before final save.
- **Tables**: default sort sensible, search always visible, empty state explains why and offers the next action; actions in a row menu; never more than 2 primary actions visible.
- **Destructive**: prefer archive/void over delete; ConfirmDialog states the effect ("This will remove 3 students from Class S.2A."); Undo toast where reversible.
- **Success feedback**: toast + inline state ("Saved on this phone, uploads when online").
- **Loading**: skeletons, never spinners alone for lists; optimistic UI because data is local.
- **Printing**: every list/report has a Print button using print CSS (A4 portrait/landscape; receipts 80 mm). Print header = crest mark + school name + date.
- **Copy**: sentence case, verbs on buttons ("Save marks", not "Submit"), numbers formatted `UGX 150,000`, dates `11 Dec 2026`.
- **Accessibility**: landmarks, aria-live for toasts and sync changes, keyboard operable tables, labelled switches, reduced motion, high-contrast mode.

## 5. Public website look
- Header: horizontal lockup left, nav centre/right (About, Academics, Admissions, News, Vacancies, Results, Contact), crimson "Apply now" button, shrinks on scroll. Mobile: hamburger sheet with big links and a WhatsApp button.
- **Home**: hero (navy-900 gradient over a real school photo, SunRays motif, crest, headline "Unity Fosters Change", subline with district and founding year, two buttons: Apply now / Meet the school) -> key figures strip (students, teachers, UCE sit-ins - all editable) -> "Our story" (ArchPhoto + short text) -> Why Koreng (4 value cards) -> Latest news -> Open vacancies -> Gallery teaser -> Friends & Partners logos (ACEM, Embrace Uganda, community) -> crimson call-to-action band -> footer.
- **Our history** timeline: 2017 founded by the community; Koreng Primary lent classrooms; ACEM support; March 2020 lockdown; 2024 reopening; S.4 and second UCE cohort; today. Content is editable in the CMS.
- Section headings use RibbonTitle; photos use rounded 16 or ArchPhoto; plenty of white space; cards with soft shadows; footer navy with a thin gold rule, contact, map link, social, "Powered by KSS-MIS".
- Performance: no layout shift, images lazy and responsive (`srcset`, WebP), fonts preloaded, < 150 KB critical transfer, Lighthouse mobile performance >= 85, accessibility >= 95.

## 6. Documents (print)
Letterhead = horizontal lockup + address line + contact line. Report cards, receipts, admission letters use Source Sans 3 body, Poppins headings, Source Serif 4 for letter text. Crimson hairline under the header, navy table headers, light `sky-tint` zebra rows. QR code bottom-right on report cards and receipts.
