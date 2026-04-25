# PHASE 1 — Deep Enterprise Product Analysis

**Project:** School Sphere Ecosystem
**Type:** Multi-tenant Multi-school SaaS ERP + Education Operating System
**Region focus:** Bangladesh (extensible to South Asia / global)
**Stack lock:** Laravel 10 LTS, PHP 8.2, MySQL 8, Blade + Livewire 3 + Alpine + Tailwind 3, Flutter 3.24+, cPanel-first deployment.

---

## 1. Vision & Positioning

School Sphere is a vertical SaaS where **one super-admin company** operates a centralized platform and **many schools / colleges / coaching centers** subscribe as isolated tenants. Each tenant runs its own campus on the platform with no awareness of other tenants.

It is **not** a generic admin panel; it is a domain-specific Education Operating System with deep flows for academic operations, examinations, finance, communication and parent engagement — comparable to Fedena / Gibbon / Classter / Edumarshal but engineered for Bangladesh-first realities (bKash, BD SMS, low-bandwidth devices, Bengali UI, cPanel hosting reality of local resellers).

### 1.1 Why a vertical SaaS, not a generic ERP

* School operations have hard, calendar-driven cycles (term, exam, result, promotion, fee cycle) that generic ERPs cannot model cleanly.
* Educational data is sensitive (minors), demanding strict RBAC, audit trail, and parental consent flows.
* Bangladesh schools rarely have dev teams; the platform must be **operable by non-technical staff**: clerk, accountant, principal.

### 1.2 Two-sided product surface

| Surface | Audience | Channel |
|---|---|---|
| SaaS Operator Console | Platform owner, support, billing | Web (super-admin subdomain) |
| Tenant (School) Console | Owner, principal, teachers, accountant, librarian, etc. | Web (per-school subdomain or path) |
| Parent / Student Portal | Parents, students | Web + Mobile (Flutter) |
| Public Marketing Site | Prospects | Web (root domain) |
| Admission Microsite | Applicants | Web (per-school) |

---

## 2. Stakeholder Map

### 2.1 SaaS-level actors
1. **Super Admin** — owns platform, manages tenants, plans, global config.
2. **SaaS Support Staff** — read-only tenant impersonation, ticketing.
3. **Billing Operator** — manages invoices, refunds, recovery.
4. **Sales Rep** — onboarding, demo tenants, lead pipeline.

### 2.2 Tenant-level actors (per school)
1. **School Owner / Director** — root account for the tenant.
2. **Principal / Academic Head** — academic operations.
3. **Vice Principal** — section-scoped academic.
4. **Department Head** — subject/dept scoped.
5. **Teacher / Faculty** — class/subject scoped.
6. **Class Teacher** — homeroom + attendance lead.
7. **Exam Controller** — exam config, schedule, result publish.
8. **Accountant / Bursar** — fees, salaries, expenses.
9. **HR Manager** — employee lifecycle.
10. **Librarian** — books, issue/return.
11. **Hostel Warden** — room/bed/leave/visitor.
12. **Transport Manager** — routes, vehicles, drivers, students.
13. **Inventory Manager** — assets, stock, vendors.
14. **Front Desk / Receptionist** — visitor log, complaints, calls.
15. **IT Admin** — user provisioning, integrations, backups.
16. **Counselor** — student wellbeing, behaviour.
17. **Health Officer** — medical records.
18. **Student** — own academic + fee + library + transport view.
19. **Parent / Guardian** — multi-child view, fees, attendance, events.
20. **Alumni** — read-only legacy, donations, events.
21. **Applicant** — admission portal only.

### 2.3 External actors
* **Payment Gateway** (bKash, Nagad, Rocket, SSLCommerz, Stripe)
* **SMS Gateway** (SSL Wireless, BulkSMSBD)
* **Email Provider** (SMTP via cPanel; SES/Mailgun for VPS)
* **Government Reporting** (BANBEIS, Education Board APIs — future)
* **Push Service** (FCM via Flutter)

---

## 3. Tenant Isolation Model

Locked decision: **single shared MySQL database with `tenant_id` column on every tenant-scoped table**, enforced by:

1. **Global Eloquent scope** `BelongsToTenantScope` auto-injected on tenant models.
2. **Auto-fill creating event** that stamps `tenant_id` from the current request context.
3. **Middleware** `ResolveTenant` that loads tenant from subdomain / domain / session and binds `App\Tenancy\TenantContext` singleton.
4. **DB-level guard:** unique composite indexes always include `tenant_id` first; foreign keys never cross tenant boundary.
5. **Storage isolation:** files stored under `storage/tenants/{tenant_id}/...` with signed URLs.
6. **Cache key prefix:** every cache key prefixed `t{tenant_id}:`.
7. **Queue isolation:** jobs serialize tenant_id and re-bind context inside `handle()` via a `TenantAware` trait.
8. **Logging:** Monolog processor injects `tenant_id`, `user_id`, `request_id`.

### Why not DB-per-tenant on cPanel
cPanel does not allow programmatic database creation without UAPI/WHM root. Single-DB + tenant_id keeps onboarding instant and backup trivial. The codebase abstracts the resolver, so a future migration to DB-per-tenant requires only swapping `TenantContext` and Eloquent connection — no controller changes.

---

## 4. Subscription & Plan Model

### 4.1 Plans (default catalog)
| Plan | Students | Staff | SMS/mo | Storage | Mobile App | Price (BDT/mo) |
|---|---|---|---|---|---|---|
| Trial (14d) | 50 | 10 | 100 | 1 GB | No | 0 |
| Starter | 300 | 30 | 1,000 | 5 GB | No | 1,500 |
| Standard | 1,000 | 100 | 5,000 | 25 GB | Yes | 4,500 |
| Pro | 3,000 | 300 | 20,000 | 100 GB | Yes | 12,000 |
| Enterprise | Unlimited | Unlimited | Custom | Custom | Yes | Custom |

### 4.2 Quotas enforced in code
`App\Tenancy\PlanQuota::check('students.create')` middleware-style guard, called from FormRequest `authorize()`.

### 4.3 Add-ons
* Extra SMS pack (1k / 5k / 10k)
* Extra storage (10 GB / 50 GB)
* White-label branding
* Custom domain
* Priority support
* Online classes (Zoom/Jitsi integration)

### 4.4 Billing cycle
Monthly + Yearly (yearly = 10× monthly, two months free). Invoice generated 7 days before cycle end. 7-day grace period on failure → tenant marked `suspended`, read-only access, then `terminated` after 30 days with data export window.

---

## 5. Bounded Contexts (Domain Modules)

Each context owns its tables, models, services, policies, jobs, events and views. Cross-context interaction is via **events** (e.g. `StudentEnrolled`, `FeeCollected`, `ExamPublished`) — never direct model import.

| # | Bounded Context | Owning Tenant Roles | Critical Flows |
|---|---|---|---|
| 1 | **SaaS Core** | Super Admin | Tenants, plans, billing, impersonation |
| 2 | **Identity & Access** | Owner, IT Admin | Users, roles, permissions, 2FA, sessions, audit |
| 3 | **Organization** | Owner | Branches/campuses, departments, academic year, term |
| 4 | **Admissions** | Principal, Receptionist | Application, screening, interview, enrollment, ID issue |
| 5 | **Academic** | Principal, Class Teacher | Class, section, subject, syllabus, lesson plan |
| 6 | **Student Lifecycle** | Class Teacher, Owner | Enroll, transfer, promote, alumni, disciplinary |
| 7 | **HR & Staff** | HR | Recruit, profile, contract, leave, performance |
| 8 | **Payroll** | Accountant, HR | Salary structure, payslip, tax, EFT |
| 9 | **Attendance** | Class Teacher, Teacher | Daily, period-wise, biometric ingest, leave |
| 10 | **Timetable** | Principal, Exam Controller | Slot, period, substitution, room conflict |
| 11 | **Examinations** | Exam Controller | Exam plan, seat plan, marks, grading scheme, result |
| 12 | **Grading & Reports** | Exam Controller, Class Teacher | Mark sheet, transcript, progress report, GPA |
| 13 | **Fee Management** | Accountant | Fee head, structure, due, collection, waiver, late fine |
| 14 | **Accounts** | Accountant | Voucher, journal, ledger, trial balance, P&L |
| 15 | **Library** | Librarian | Catalog, issue/return, reservation, fine |
| 16 | **Hostel** | Warden | Building, room, bed, allocation, leave, visitor |
| 17 | **Transport** | Transport Mgr | Route, stop, vehicle, driver, student assignment, GPS hook |
| 18 | **Inventory & Assets** | Inventory Mgr | Item, vendor, GRN, issue, asset tag, depreciation |
| 19 | **Communication** | Anyone w/ permission | Email, SMS, push, in-app, templates, broadcasts |
| 20 | **Notice & Events** | Principal | Bulletin, calendar, RSVP, gallery |
| 21 | **LMS / Online Class** | Teacher | Course, lesson, video, quiz, assignment, submission, plagiarism |
| 22 | **Homework** | Class Teacher, Teacher | Assign, submit, grade, feedback |
| 23 | **Parent Portal** | Parent | Multi-child, dashboard, fees, attendance, results |
| 24 | **Student Portal** | Student | Schedule, marks, library, fees |
| 25 | **Front Desk** | Receptionist | Visitor, complaint, call log, postal |
| 26 | **Health & Counseling** | Health Officer, Counselor | Medical, prescription, session note (privacy locked) |
| 27 | **Document Mgmt** | Anyone w/ permission | Folder, file, version, ACL, share-link |
| 28 | **Reports & Analytics** | Owner, Principal | Pre-built + custom builder, schedules, dashboards |
| 29 | **Settings & Branding** | Owner | Logo, colors, locale, working days, holiday |
| 30 | **Audit & Compliance** | Owner, IT | Activity log, login log, export log, GDPR-ish requests |
| 31 | **Mobile Sync** | All | Token, device, push registration, offline cache hints |

---

## 6. Critical Non-Functional Requirements

### 6.1 Performance
* p95 page load < 1.5s on 3G (40 KB initial JS budget per page).
* Dashboard widgets lazy-loaded via Livewire.
* List endpoints paginated 25/50/100; never return >500 rows raw.
* DB queries indexed for tenant_id + dominant filter (e.g. `(tenant_id, class_id, date)`).

### 6.2 Security
* Session cookie `Secure`, `HttpOnly`, `SameSite=Lax`.
* CSRF on every form, signed routes for downloads.
* Rate limit: 60 req/min per IP, 5 login attempts / 5 min per email.
* Password rules: min 10 chars, breach check via `pwned-passwords` (offline list).
* Optional 2FA (TOTP) for owner/admin/accountant.
* All file uploads MIME-sniffed + size-capped + virus-scanned (ClamAV optional on VPS).
* PII encrypted at rest using `encrypted` cast for medical/financial fields.
* Audit log on every create/update/delete to high-risk tables.

### 6.3 Localization
* Bengali (`bn`) + English (`en`) bundled.
* Bengali numerals optional via `App\Support\BnNumber` helper.
* Hijri + Bengali calendar overlay for holidays/events.
* Currency: BDT default, multi-currency in plan settings.
* Time zone: Asia/Dhaka by default, per-tenant overridable.

### 6.4 Accessibility
* WCAG 2.1 AA target.
* Keyboard navigable. ARIA labels on dashboard widgets.
* Screen-reader friendly mark sheet export.

### 6.5 Reliability & Operations
* Daily DB backup via cPanel cron → off-site (S3-compatible / Wasabi / B2).
* Per-tenant export-to-zip (data portability).
* Soft-delete on all destructive actions; 30-day undelete window.
* Idempotent payment webhooks with dedup keys.

### 6.6 cPanel-specific constraints baked into architecture
* No daemonized workers — queue worker driven by **per-minute cron** running `queue:work --stop-when-empty --max-time=55`.
* Scheduler also via cron (`* * * * * php artisan schedule:run`).
* No Redis assumption — cache, session, queue all default to **database** driver, with `.env`-flippable upgrade path to Redis on VPS.
* No symlinked `public_html` storage — `php artisan storage:link` documented for cPanel home.
* Composer cache pre-warmed in deploy zip; tenant doesn't need composer install in cPanel.

### 6.7 Compliance
* Data Retention Policy per tenant (default 7 years for financial, 3 years for attendance, indefinite for academic record on student request).
* Right-to-export, right-to-be-forgotten flows for parents.
* Activity log immutable (append-only), exported on legal demand.

---

## 7. Risk Register

| Risk | Likelihood | Impact | Mitigation |
|---|---|---|---|
| Cross-tenant data leak | Med | Catastrophic | Global scope + composite indexes + tenant audit job nightly |
| Payment webhook replay | Med | High | Idempotency table keyed on (gateway, txn_id) |
| cPanel crash on big imports | High | Medium | Chunked queue jobs, max 500 rows per chunk, resumable |
| SMS gateway downtime | Med | Medium | Driver fallback chain (SSL → BulkSMSBD → log-only) |
| Backup not restored testable | High | Catastrophic | Monthly auto-restore drill on staging tenant |
| Plan limit bypass via API | Med | High | Quota check in FormRequest + service layer (defense in depth) |
| Teacher seeing wrong class marks | Med | High | Policy `MarkSheetPolicy` checks teacher-class assignment |
| Fee waiver fraud | Low | High | Two-person approval, audit log, monthly reconciliation report |
| Student PII exposed in URL | Med | High | All student fetches via opaque ULID, never auto-increment ID |

---

## 8. Success Metrics

* Onboarding: school can sign up → see dashboard → import students CSV → take attendance < **30 minutes** with zero support call.
* SaaS company: gross margin > 70% at 100 tenants.
* Tenant retention: > 90% annual.
* Support ticket: < 0.5 / tenant / month.
* Mobile app crash-free sessions > 99.5%.

---

## 9. Out of Scope (Phase 1 release)

* Full LMS replacement of Moodle (we provide light LMS only).
* Government Education Board API integration (planned Phase 2).
* Native iOS app (we ship Flutter cross-platform).
* AI tutoring (planned Phase 3 with embeddings + RAG).
* Marketplace for third-party plugins.

---

## 10. Phase 1 Output Checklist

- [x] Vision + positioning written
- [x] Stakeholder map (24+ roles)
- [x] Tenant isolation model decided + locked
- [x] Plan/quota model defined
- [x] 31 bounded contexts identified
- [x] NFRs set (perf, security, l10n, a11y, ops, cPanel)
- [x] Risk register
- [x] Success metrics
- [x] Out-of-scope list

➡️ Proceed to **PHASE 2 — Module Discovery (visible + hidden)**.
