# PHASE 2 — Hidden + Visible Module Discovery

Every bounded context from Phase 1 is decomposed into modules. For each module we list:
- **Visible flows** (what the user obviously needs)
- **Hidden flows** (back-office, audit, edge-case, integration — easy to forget)
- **Key entities**
- **Cross-module events emitted/consumed**

This doc is the source of truth that drives Phase 4 (page tree), Phase 5 (schema) and Phase 6 (Laravel folder layout). Every later artifact must reference a module here.

---

## A. SaaS Core (super-admin scope)

### A1. Tenants
**Visible:** create tenant, view list, edit, suspend, terminate, login-as.
**Hidden:** subdomain DNS verify, custom domain SSL provisioning hint, tenant data export, tenant data purge job (gated by retention), per-tenant feature flag overrides, tenant health score (DAU, last login, fee collection trend), referral attribution.
**Entities:** tenants, tenant_settings, tenant_feature_flags, tenant_domains, tenant_health_snapshots.
**Events emitted:** `TenantCreated`, `TenantSuspended`, `TenantTerminated`.

### A2. Plans & Subscriptions
**Visible:** plan catalog, subscribe, upgrade, downgrade, cancel.
**Hidden:** prorated upgrade math, downgrade locked until cycle end, plan deprecation (existing tenants grandfathered), feature toggle matrix per plan, quota counters reset on cycle, dunning state machine (active → past_due → suspended → terminated).
**Entities:** plans, plan_features, subscriptions, subscription_items, subscription_usage, dunning_states.
**Events:** `SubscriptionStarted`, `SubscriptionRenewed`, `SubscriptionPastDue`, `SubscriptionCanceled`.

### A3. SaaS Billing
**Visible:** invoice list, pay, download PDF.
**Hidden:** webhook reconciliation, refund flow, credit note, tax (VAT) per region, currency conversion log, failed payment retry schedule (1d, 3d, 7d), Stripe/SSLCommerz/bKash gateway differences, manual offline payment recording for enterprise.
**Entities:** saas_invoices, saas_invoice_items, saas_payments, saas_credit_notes, saas_tax_rates, saas_payment_methods.
**Events:** `InvoiceIssued`, `PaymentSucceeded`, `PaymentFailed`, `RefundIssued`.

### A4. Support & Impersonation
**Visible:** ticket inbox, reply, close.
**Hidden:** impersonation audit (every action while impersonating is logged with `impersonator_user_id`), read-only vs. write impersonation, screen-sharing hint URL generation, SLA timer, internal note vs. external reply, attachment scanning.
**Entities:** support_tickets, support_messages, support_attachments, impersonation_sessions.
**Events:** `TicketOpened`, `ImpersonationStarted`, `ImpersonationEnded`.

### A5. Sales / Leads
**Visible:** lead capture form, pipeline kanban, demo schedule.
**Hidden:** lead scoring, UTM attribution, demo tenant auto-creation (deletes after 14 days), referral commission tracking, partner portal.
**Entities:** leads, lead_activities, demo_tenants, partners.

---

## B. Identity & Access (per tenant)

### B1. Users
**Visible:** create user, edit, deactivate, reset password.
**Hidden:** email verification, phone verification (SMS OTP), forced password change on first login, password history (last 5 not reusable), account lockout after 5 failures, magic link login (parent-friendly), SSO via Google for staff (optional), session listing & remote logout, soft-delete with anonymization on hard-delete.
**Entities:** users, user_credentials, password_history, login_attempts, user_sessions, user_devices.
**Events:** `UserCreated`, `UserPasswordChanged`, `UserLoggedIn`, `UserLockedOut`.

### B2. Roles & Permissions
**Visible:** assign role to user.
**Hidden:** custom role builder (clone + edit), permission inheritance, scope filters (subject-scoped, class-scoped, branch-scoped), temporary role (auto-expire), delegation (principal delegates to vice principal during leave), permission diff audit.
**Entities:** roles, permissions, role_permissions, user_roles, role_scopes, role_delegations.

### B3. 2FA & Security
**Visible:** enable 2FA, recovery codes.
**Hidden:** WebAuthn/passkey (future), trusted device list, IP allowlist for accountants, anomaly detection (login from new country triggers email).
**Entities:** two_factor_secrets, recovery_codes, trusted_devices, ip_allowlist.

### B4. Audit Log
**Visible:** activity feed.
**Hidden:** filter by user/entity/action, export to CSV, retention policy, immutable storage (append-only), tamper hash chain (each row hashes prev).
**Entities:** activity_logs (with `prev_hash`, `hash`).

---

## C. Organization

### C1. Branches / Campuses
**Visible:** add branch, switch branch.
**Hidden:** branch-level admins, fee structure inheritance with overrides, branch closure and student migration, branch-specific holiday calendar.
**Entities:** branches, branch_admins.

### C2. Academic Year & Term
**Visible:** create year, set current.
**Hidden:** year-end rollover wizard (promote students, archive marks, carry-forward dues), overlapping term protection, multi-shift schools (morning/day) with separate terms, term lock (no edits to past terms).
**Entities:** academic_years, terms, term_locks.

### C3. Department
**Visible:** create department, assign HOD.
**Hidden:** department-scoped budget, dept performance dashboard.
**Entities:** departments, department_heads.

---

## D. Admissions

### D1. Application
**Visible:** public form, submit, pay form fee, get admit card.
**Hidden:** captcha, duplicate detection (by birth cert + parent phone), document upload size cap, OCR of birth cert (future), field-level translation, application withdraw, applicant communication thread.
**Entities:** applications, application_documents, application_payments, application_messages.

### D2. Screening & Interview
**Visible:** shortlist, schedule interview, assign panel.
**Hidden:** rubric scoring, multi-panel average, conflict-of-interest declaration, interview slot calendar, automatic reschedule on no-show.
**Entities:** screening_results, interviews, interview_panels, interview_scores.

### D3. Enrollment & ID Issue
**Visible:** select section, generate roll, print ID card.
**Hidden:** roll number scheme (configurable: yyyy + class + serial), ID card template per branch, photo crop & background remove, RFID tag mapping for biometric, transfer-in case (fetch transcript from old school).
**Entities:** enrollments, id_card_templates, id_cards, rfid_mappings.

---

## E. Academic

### E1. Class / Section / Subject
**Visible:** CRUD.
**Hidden:** class capacity vs. enrolled count alert, section transfer with marks carry, subject types (theory, practical, optional, additional), language vs. compulsory subject, subject group (science / commerce / arts), elective selection window per student.
**Entities:** classes, sections, subjects, subject_groups, class_subjects, student_subject_choices.

### E2. Syllabus & Lesson Plan
**Visible:** upload syllabus PDF, weekly lesson plan.
**Hidden:** lesson plan templates, copy from previous term, principal approval workflow, parent-visible syllabus toggle, completion tracking against plan.
**Entities:** syllabi, lesson_plans, lesson_plan_items, lesson_plan_progress.

### E3. Class Routine (overlap with Timetable F)
See Timetable.

---

## F. Timetable

### F1. Period & Slot
**Visible:** define periods.
**Hidden:** different schedules per day (Sunday–Thursday in BD; Friday off), short Saturday, prayer break slot, lunch break, after-school activity slots.
**Entities:** time_slots, day_schedules.

### F2. Routine Builder
**Visible:** drag-drop teacher to slot.
**Hidden:** teacher conflict detection, room conflict, max-periods-per-week constraint per teacher, subject contact-hours requirement check, auto-suggest engine, lock published routine.
**Entities:** routines, routine_entries.

### F3. Substitution
**Visible:** mark teacher absent → assign substitute.
**Hidden:** auto-suggest free teacher with subject competency, notify substitute via SMS+push, substitute compensation tracking for payroll.
**Entities:** substitutions.

---

## G. Attendance

### G1. Daily Student Attendance
**Visible:** mark present/absent.
**Hidden:** late arrival window, half-day rule, leave application linkage, biometric ingest reconciliation, parent SMS auto-trigger after N minutes of absence, attendance lock per day (no edits after T+1 day without approval).
**Entities:** student_attendance, attendance_locks.

### G2. Period-wise Attendance
**Visible:** per-period mark.
**Hidden:** consolidate from period to day, override conflict (present in period 1 but absent for the day), proxy detection (teacher mark all-present pattern alert).

### G3. Staff Attendance
**Visible:** in/out time.
**Hidden:** biometric device sync, GPS check-in for field staff, late count for payroll deduction, leave balance auto-decrement.
**Entities:** staff_attendance, leave_balances.

### G4. Leave Application
**Visible:** apply, approve.
**Hidden:** leave types per role, accrual policy, half-day, sandwich rule, comp-off, attachment (medical), approval chain (class teacher → vice → principal).
**Entities:** leave_types, leave_applications, leave_approvals, leave_accruals.

---

## H. Examinations

### H1. Exam Plan
**Visible:** create exam (mid-term, final).
**Hidden:** weight-in-final-grade per exam, theory/practical components per subject, internal-vs-external assessment split, retake/improvement exam with separate grading.
**Entities:** exams, exam_subjects, exam_components.

### H2. Seat Plan
**Visible:** allocate room/seat.
**Hidden:** anti-cheating layout (alternate sections per row), invigilator roster, lost ID card replacement on exam day, seat-plan PDF with photo, accommodation seat (special needs).
**Entities:** seat_plans, invigilator_assignments.

### H3. Marks Entry
**Visible:** enter marks.
**Hidden:** entry deadline lock, double-entry verification (two teachers enter, system compares), absent vs. zero distinction, missing mark report, marks moderation by exam controller, audit trail per cell change.
**Entities:** marks, marks_revisions.

### H4. Grading Scheme
**Visible:** define scheme (e.g. A+ ≥ 80).
**Hidden:** subject-specific grade scale (e.g. religion is pass/fail only), GP calculation, optional subject best-of-N rule (BD HSC quirk), grade boundary curving.
**Entities:** grading_schemes, grading_bands, subject_grading_overrides.

### H5. Result Publish
**Visible:** publish result, parent SMS.
**Hidden:** principal sign-off gate, embargo window (publish at scheduled time), individual rank vs. section vs. class rank, GPA-tied tie-breaker rules, withheld result (fee due / disciplinary).
**Entities:** result_publications, result_holds.

### H6. Mark Sheet & Transcript
**Visible:** download.
**Hidden:** template per board (NCTB-aligned for BD), watermark, signature image, QR-code verification URL, regenerate on correction with version number.
**Entities:** marksheet_templates, marksheets, transcripts.

---

## I. Fee Management

### I1. Fee Head & Structure
**Visible:** define heads (tuition, exam, transport).
**Hidden:** mandatory vs. optional, tax applicability per head, GL account mapping, fee structure inheritance (class default + per-student override), sibling discount rule, scholarship rule.
**Entities:** fee_heads, fee_structures, fee_structure_items, scholarships.

### I2. Fee Generation
**Visible:** generate monthly bill.
**Hidden:** carry-forward dues, late fee accrual schedule (after 5th, after 10th), pro-rata for new admission mid-month, holiday-aware due date, per-student waiver, refund handling.
**Entities:** fee_bills, fee_bill_items, fee_waivers, fee_refunds.

### I3. Fee Collection
**Visible:** collect cash, online pay.
**Hidden:** partial payment allocation (oldest dues first), receipt printing (thermal + A4), gateway settlement reconciliation, cheque clearing flow with hold period, post-dated cheque tracking.
**Entities:** fee_payments, fee_receipts, cheque_clearings.

### I4. Reminders & Recovery
**Visible:** SMS reminder.
**Hidden:** escalation ladder (gentle → firm → final), bulk reminder with personalization, opt-out per parent, ability-to-pay flagging (pause reminders).

---

## J. Accounting

### J1. Chart of Accounts
**Visible:** account tree.
**Hidden:** standard COA seed (asset, liability, income, expense), control accounts (AR, AP, fee receivable), branch-segmented accounts.
**Entities:** chart_of_accounts.

### J2. Journal & Voucher
**Visible:** create journal entry.
**Hidden:** auto-journal from fee collection, payroll, vendor payment; reverse entry; period close; multi-currency.
**Entities:** vouchers, voucher_lines, period_closures.

### J3. Reports
P&L, Balance Sheet, Trial Balance, Cash Flow, Aged Receivables, Aged Payables, Tax report.

### J4. Budget
**Hidden:** budget vs. actual variance, departmental budget, alert on overrun.
**Entities:** budgets, budget_lines.

---

## K. HR & Payroll

### K1. Employee
**Visible:** profile, contract, documents.
**Hidden:** family info, emergency contact, qualification verification, contract expiry alerts, PF / gratuity tracking, separation workflow with clearance checklist.
**Entities:** employees, employee_contracts, employee_documents, employee_qualifications, separations.

### K2. Salary Structure
**Visible:** define components (basic, HRA, transport).
**Hidden:** statutory components (income tax slab BD), provident fund, deduction rules, allowance taxability flags, increment history.
**Entities:** salary_structures, salary_components, salary_assignments.

### K3. Payslip Generation
**Visible:** monthly payslip.
**Hidden:** attendance-driven proration, leave-without-pay deduction, overtime, advance recovery, tax projection with annual smoothing, year-end Form-16-style certificate.
**Entities:** payslips, payslip_items, salary_advances, tax_certificates.

### K4. Performance & Appraisal
**Visible:** annual review.
**Hidden:** 360 feedback, KPI per role, appraisal cycle workflow, increment computation.
**Entities:** appraisals, appraisal_kpis, appraisal_reviews.

---

## L. Library

### L1. Catalog
**Visible:** add book.
**Hidden:** ISBN lookup (Google Books/OpenLibrary), accession number scheme, multi-copy tracking, classification (Dewey/local), reserve copy, lost book replacement cost.
**Entities:** books, book_copies, book_categories.

### L2. Issue / Return
**Visible:** issue book.
**Hidden:** member type quota (student=2, teacher=5), due date by member type, renewal limit, fine schedule, hold/reservation queue, lost-not-returned escalation.
**Entities:** book_issues, book_holds, book_fines.

### L3. Digital Library
**Hidden:** PDF storage with watermark per user, view tracking, copy-protect viewer, expiry on subscription end.
**Entities:** digital_books, digital_views.

---

## M. Hostel

### M1. Building / Room / Bed
**Visible:** define.
**Hidden:** room types (AC/non-AC, single/double), gender segregation enforcement, maintenance status (under repair).
**Entities:** hostel_buildings, hostel_rooms, hostel_beds.

### M2. Allocation
**Visible:** assign student to bed.
**Hidden:** waiting list, swap requests, vacate flow with damage assessment, fee linkage to fee module.
**Entities:** hostel_allocations, hostel_waitlist, room_damages.

### M3. Mess
**Visible:** menu, attendance.
**Hidden:** menu rotation, allergen tags, special diet, daily mess attendance for billing, vendor management for catering.
**Entities:** mess_menus, mess_attendance, mess_vendors.

### M4. Visitor & Leave
Visitor log, gate pass, parent notification on entry/exit, hostel leave with parent OTP approval.
**Entities:** hostel_visitors, hostel_leaves.

---

## N. Transport

### N1. Vehicle / Driver
Visible CRUD; **Hidden:** fitness certificate expiry, insurance expiry, license expiry alerts, fuel log, maintenance log.
**Entities:** vehicles, drivers, vehicle_documents, fuel_logs, maintenance_logs.

### N2. Route / Stop
**Visible:** define.
**Hidden:** stop ETA, route map polyline, distance-based pricing, capacity vs. allocation, alternate driver.
**Entities:** routes, stops, route_stops.

### N3. Student Transport
Visible: assign student to route+stop. **Hidden:** monthly billing tie-in, route change request workflow.
**Entities:** student_transports.

### N4. Live Tracking
**Hidden:** GPS device API ingest, parent live map, geofence alerts (entered/left school zone), speed alert.
**Entities:** vehicle_locations, geofences, geofence_events.

---

## O. Inventory & Assets

### O1. Item / Vendor / GRN
Visible CRUD. **Hidden:** stock valuation method (FIFO/avg), reorder level alert, vendor rating, multi-store, inter-store transfer.
**Entities:** items, item_categories, vendors, grns, grn_lines, store_locations.

### O2. Issue / Return
**Hidden:** issue to employee/department, asset tagging (computers, projectors), depreciation schedule, audit count.
**Entities:** stock_issues, asset_register, depreciation_runs.

---

## P. Communication

### P1. Channel Drivers
Email (SMTP/Mailgun/SES), SMS (SSL Wireless, BulkSMSBD, log-only fallback), Push (FCM), In-app, WhatsApp (future).
**Entities:** comm_channels, comm_credentials, comm_drivers.

### P2. Templates
Subject + body with handlebars-style variables, multi-locale, preview, version history, A/B for marketing.
**Entities:** comm_templates, comm_template_versions.

### P3. Broadcasts
Audience builder (class, section, role, custom), scheduled send, throttle, opt-out honor, delivery report (sent / failed / opened / clicked).
**Entities:** comm_broadcasts, comm_recipients, comm_delivery_logs.

### P4. SMS Quota
Plan-linked counter, top-up, low-balance alert, per-tenant gateway override.
**Entities:** sms_quotas, sms_topups.

---

## Q. Notice & Events

### Q1. Notice Board
**Visible:** post notice.
**Hidden:** scope (all / class / role), pin, expiry, attachment, multilingual, parent acknowledgement tracking.
**Entities:** notices, notice_acknowledgements.

### Q2. Calendar & Events
**Visible:** add event.
**Hidden:** RSVP, capacity, ticketing (paid events), gallery upload from event, recurring events, holiday vs. event distinction.
**Entities:** events, event_rsvps, event_galleries.

---

## R. LMS / Online Class

### R1. Course & Lesson
**Visible:** create course.
**Hidden:** drip schedule, prerequisite, completion certificate, copy-from-template.
**Entities:** courses, course_lessons, course_resources.

### R2. Live Class
Zoom/Jitsi link, recording link storage, attendance ingestion from join logs.
**Entities:** live_classes, live_attendance.

### R3. Quiz & Assessment
Question bank, randomization, time limit, auto-grade MCQ, manual grade descriptive, plagiarism flag (Levenshtein ratio).
**Entities:** quizzes, questions, question_options, attempts, attempt_answers.

---

## S. Homework & Assignments

**Visible:** assign, submit, grade.
**Hidden:** late submission penalty, group submission, peer review, rubric grading, AI similarity score, parent visibility.
**Entities:** assignments, assignment_submissions, assignment_grades, rubrics, rubric_scores.

---

## T. Parent Portal

**Visible:** child dashboard, fees, attendance, results, notice, messages.
**Hidden:** multi-child unified inbox, child switcher, leave application on behalf, fee due alerts, teacher chat (moderated, archive-only by school), parental consent for trips.
**Entities:** parents, parent_student_links, parent_consents, parent_messages.

---

## U. Student Portal

Schedule, syllabus, assignments, marks, library, fees, leave application, peer profile (privacy-controlled), feedback.

---

## V. Front Desk

Visitor log, complaint register, call log, postal in/out, lost & found, notice display TV. **Hidden:** visitor photo capture, blocklist, repeat-visitor alert.
**Entities:** visitors, complaints, call_logs, postals, lost_items.

---

## W. Health & Counseling

**Hidden:** access restricted by role to nurse/counselor only; student PII encrypted; consent required for parent visibility; behavioral notes immutable after 24h.
**Entities:** medical_records, prescriptions, counseling_sessions, behavior_incidents.

---

## X. Document Management

Folder + file, ACL per role/user, versioning, share-link with expiry & password, virus scan hook, soft-delete with 30-day undelete.
**Entities:** doc_folders, doc_files, doc_versions, doc_shares.

---

## Y. Reports & Analytics

### Y1. Pre-built Reports
Attendance summary, fee collection, exam result analysis, payroll summary, library circulation, hostel occupancy, transport route load, etc. Export PDF/Excel.

### Y2. Custom Report Builder
Saved queries on a curated dataset model, scheduled email delivery, role-restricted.
**Entities:** saved_reports, report_schedules, report_runs.

### Y3. Dashboards
Owner / Principal / Teacher / Accountant / Parent each have role-tuned dashboards with KPI cards, charts, drill-through.

---

## Z. Settings & Branding

Logo, favicon, primary color, locale default, currency, working days, holiday calendar, payment gateway keys, SMS gateway, custom domain, white-label app icon, notification preferences.
**Entities:** tenant_settings (key/value), brand_assets, holiday_calendars.

---

## AA. Audit & Compliance

Activity log viewer, login log, data export request, data deletion request, retention policy, legal hold flag.
**Entities:** export_requests, deletion_requests, legal_holds.

---

## AB. Mobile Sync

Device register, push token, offline cache hint payload, force-update banner, feature flag bridge.
**Entities:** mobile_devices, push_tokens, app_versions.

---

## Module → Phase 5 Schema mapping

Each entity bullet above is the input to Phase 5 migration generation. Phase 5 will produce concrete column definitions, indexes, foreign keys, and seeders.

## Module → Phase 6 Folder mapping

Each top-level group (A–AB) becomes a `Domain` folder under `app/Domains/{Group}/` with sub-namespaces: `Models`, `Services`, `Policies`, `Http/Controllers`, `Http/Requests`, `Http/Resources`, `Events`, `Listeners`, `Jobs`, `Repositories`.

## Module → Phase 8 Page mapping

Phase 4 will compile every "Visible" bullet into a sidebar menu entry → route → blade view → Livewire component graph.

➡️ Proceed to **PHASE 3 — Role Permission Matrix**.
