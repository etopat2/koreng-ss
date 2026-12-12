# Grading systems and report-card formats (Ugandan style)

**All values below are editable seeded defaults** (to be confirmed with the Director of Studies and current UNEB/NCDC guidance). The engine is data-driven: schemes are rows (bands, points, descriptors, aggregation rules), never code branches. Admins choose a scheme per level and academic year in Settings; changes are versioned so past reports never change.

## Three grading systems
### G1 - O-Level 9-point (D1-F9) with aggregates and divisions (legacy UCE style)
Bands (percentage, editable): D1 80-100, D2 75-79, C3 70-74, C4 65-69, C5 60-64, C6 55-59, P7 50-54, P8 45-49, F9 0-44. Grade points = number in the grade (D1=1 ... F9=9). **Aggregate** = sum of best N subjects (default 8, with rules for compulsory subjects, configurable). **Division** from aggregate (defaults): I 8-32, II 33-45, III 46-58, IV 59-72, U 73+. Remarks per band (Excellent, Very good, Good, Satisfactory, Fair, Pass, Weak...).

### G2 - Lower Secondary Curriculum (competency-based) A-E
Per subject: **CA (school-based assessment) weight and exam weight configurable** (default CA 20% / end-of-term exam 80% for final-year summaries; term reports may show CA and exam separately). Subject grade bands (editable): A 80-100 Outstanding, B 70-79 Very good, C 60-69 Good, D 50-59 Satisfactory, E 0-49 Needs support. Competency scale for Activities of Integration/projects: 3 Outstanding, 2 Moderate, 1 Basic (editable labels). Generic skills and values descriptors (communication, critical thinking, collaboration, digital literacy, responsibility, etc.) rated with the same 3-level scale. Overall average and position are optional switches.

### G3 - A-Level (UACE) principal/subsidiary points (seeded, dormant until A-level is enabled)
Principal subjects A=6, B=5, C=4, D=3, E=2, O=1, F=0 (percentage bands editable); subsidiary subjects (e.g. General Paper, Sub-ICT/Sub-Math) pass=1 / fail=0 using D1-C6 pass boundaries (editable). Total points (max 20 for three principals + two subsidiaries by default). Subject combinations (PCM, BCG, HEG, etc.) are data.

## Four report-card formats (choose in Settings; all print on A4, work offline)
1. **R1 Classic Term Report** - one page: learner block (photo, name, admission no., class, house), table of subjects with CA, Exam, Final, Grade, Remark, Teacher initials, class position and out-of, attendance summary, class teacher and Headteacher comments, next term dates and fees balance (switchable), signature/stamp images, QR verification.
2. **R2 UNEB-Style O-Level Report** - subjects with Score, Grade (D1-F9), Points, Aggregate, Division, grade summary line, comments. For S.3/S.4 and mock exams (G1).
3. **R3 Competency-Based Lower Secondary Report** - subject grades with descriptors, Activities of Integration/project ratings, generic skills and values grid, learner reflections and teacher comments, CA vs exam columns (G2).
4. **R4 Compact Progress Report (mid-term/weekly)** - landscape half-page or A5: several assessments across the term with trend arrows, attendance, one comment line. Good for parent meetings and quick distribution.
Common features: crest letterhead from Settings, optional watermark, comment bank, withholding rule when fees are unpaid (Headteacher override), batch print for a class, PDF export, QR code to verify authenticity.

## Settings the engine must expose
Scheme per level/year, subjects used in aggregate (best N, compulsory), CA/exam weights, rounding, pass mark per subject, ranking method (ties share rank), what appears on each report format, comment-bank bands, signature images.
