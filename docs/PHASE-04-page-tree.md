# PHASE 4 — Full Dashboard / Menu / Page Tree

This phase enumerates **every URL** that exists in the product, organized by tenant scope and role. Each page entry lists:
- `route_name` (Laravel named route)
- `path` (URL pattern)
- `controller@method`
- `permission` (gate)
- `view` (blade or Livewire component)

This document drives `routes/web.php`, `routes/api.php`, the sidebar JSON in `config/menu.php`, and the breadcrumb registry.

---

## 1. URL Layout Strategy

| Surface | Host pattern | Example |
|---|---|---|
| Public marketing | `https://{root}/` | `https://schoolsphere.com/` |
| SaaS super-admin | `https://admin.{root}/` | `https://admin.schoolsphere.com/dashboard` |
| Tenant app | `https://{tenant}.{root}/` or path-based `https://{root}/t/{tenant}` | `https://demoschool.schoolsphere.com/dashboard` |
| Custom domain | tenant-mapped CNAME | `https://greenfield.edu.bd/` |
| API | `https://{tenant}.{root}/api/v1/...` | `.../api/v1/me` |
| Admission microsite | `https://{tenant}.{root}/admission` | public-ish |

Tenant resolution middleware: tries (1) `Host` header subdomain → tenants.subdomain, (2) custom `tenants.custom_domain`, (3) `X-Tenant-Id` header for API testing, (4) `t/{slug}` path prefix fallback.

---

## 2. Public Marketing (no auth)

| Route | Path | Controller |
|---|---|---|
| `home` | `/` | PublicController@home |
| `pricing` | `/pricing` | PublicController@pricing |
| `features` | `/features/{slug?}` | PublicController@features |
| `about` | `/about` | PublicController@about |
| `contact` | `/contact` | PublicController@contact |
| `contact.submit` | POST `/contact` | LeadController@store |
| `signup` | `/signup` | TenantSignupController@show |
| `signup.submit` | POST `/signup` | TenantSignupController@store |
| `login` | `/login` | LoginController@show |
| `login.submit` | POST `/login` | LoginController@store |
| `password.request` | `/forgot-password` | PasswordResetController@show |
| `password.email` | POST `/forgot-password` | PasswordResetController@email |
| `password.reset` | `/reset-password/{token}` | PasswordResetController@form |
| `password.update` | POST `/reset-password` | PasswordResetController@update |
| `legal.terms` | `/terms` | LegalController@terms |
| `legal.privacy` | `/privacy` | LegalController@privacy |

---

## 3. SaaS Super-Admin (host: admin.*)

Layout: `resources/views/saas/layouts/app.blade.php` with sidebar groups.

### 3.1 Dashboard
- `saas.dashboard` `/` → `Saas/DashboardController@index` → `saas.dashboard` (KPIs: MRR, ARR, churn, active tenants, signups today, support load).

### 3.2 Tenants
- `saas.tenants.index` `/tenants` → list (filter, search, status)
- `saas.tenants.create` `/tenants/create`
- `saas.tenants.store` POST `/tenants`
- `saas.tenants.show` `/tenants/{tenant}` (overview, plan, health, audit)
- `saas.tenants.edit` `/tenants/{tenant}/edit`
- `saas.tenants.update` PATCH `/tenants/{tenant}`
- `saas.tenants.suspend` POST `/tenants/{tenant}/suspend`
- `saas.tenants.terminate` POST `/tenants/{tenant}/terminate`
- `saas.tenants.impersonate` POST `/tenants/{tenant}/impersonate`
- `saas.tenants.export` POST `/tenants/{tenant}/export`
- `saas.tenants.flags` `/tenants/{tenant}/flags`

### 3.3 Plans & Subscriptions
- `saas.plans.index` `/plans`
- `saas.plans.create` `/plans/create`
- `saas.plans.edit` `/plans/{plan}/edit`
- `saas.plans.deprecate` POST `/plans/{plan}/deprecate`
- `saas.subscriptions.index` `/subscriptions`
- `saas.subscriptions.show` `/subscriptions/{subscription}`
- `saas.subscriptions.upgrade` POST `/subscriptions/{subscription}/upgrade`
- `saas.subscriptions.cancel` POST `/subscriptions/{subscription}/cancel`

### 3.4 Billing
- `saas.invoices.index` `/invoices`
- `saas.invoices.show` `/invoices/{invoice}`
- `saas.invoices.download` `/invoices/{invoice}/pdf`
- `saas.invoices.refund` POST `/invoices/{invoice}/refund`
- `saas.payments.index` `/payments`
- `saas.payments.reconcile` POST `/payments/reconcile`
- `saas.creditnotes.index` `/credit-notes`

### 3.5 Support
- `saas.tickets.index` `/support/tickets`
- `saas.tickets.show` `/support/tickets/{ticket}`
- `saas.tickets.reply` POST `/support/tickets/{ticket}/reply`
- `saas.tickets.close` POST `/support/tickets/{ticket}/close`

### 3.6 Sales
- `saas.leads.index` `/leads`
- `saas.leads.show` `/leads/{lead}`
- `saas.leads.convert` POST `/leads/{lead}/convert`
- `saas.partners.index` `/partners`

### 3.7 System
- `saas.settings.index` `/settings`
- `saas.settings.gateways` `/settings/gateways`
- `saas.settings.taxes` `/settings/taxes`
- `saas.settings.featureflags` `/settings/feature-flags`
- `saas.audit.index` `/audit`

---

## 4. Tenant App (host: {tenant}.*)

Layout: `resources/views/app/layouts/app.blade.php`. Sidebar built from `config/tenant_menu.php` filtered by user permissions.

Common authentication: `middleware('auth', 'tenant', 'verified')`.

### 4.0 Profile (every authenticated user)
- `profile.show` `/profile`
- `profile.edit` `/profile/edit`
- `profile.update` PATCH `/profile`
- `profile.password.update` PATCH `/profile/password`
- `profile.2fa.show` `/profile/2fa`
- `profile.2fa.enable` POST `/profile/2fa`
- `profile.2fa.disable` DELETE `/profile/2fa`
- `profile.sessions.index` `/profile/sessions`
- `profile.sessions.revoke` DELETE `/profile/sessions/{session}`
- `profile.devices.index` `/profile/devices`

### 4.1 Dashboard (role-tuned)
- `dashboard` `/dashboard` → resolver picks per-role widget bundle.
- Owner dashboard widgets: school KPIs (students, staff, fee collection mtd, attendance%, pending dues, upcoming events, support tickets).
- Principal: academic KPIs.
- Class teacher: today's attendance, pending homework grading, parent messages.
- Accountant: today's collection, pending dues, gateway settlement.
- Parent: child cards.
- Student: today's classes, pending homework, marks.

### 4.2 Organization
- `org.branches.index` `/org/branches`
- `org.branches.create` `/org/branches/create`
- `org.branches.edit` `/org/branches/{branch}/edit`
- `org.years.index` `/org/years`
- `org.years.create` `/org/years/create`
- `org.years.lock` POST `/org/years/{year}/lock`
- `org.years.rollover` POST `/org/years/{year}/rollover`
- `org.terms.index` `/org/terms`
- `org.departments.index` `/org/departments`

### 4.3 Identity
- `identity.users.index` `/users`
- `identity.users.create` `/users/create`
- `identity.users.show` `/users/{user}`
- `identity.users.edit` `/users/{user}/edit`
- `identity.users.lock` POST `/users/{user}/lock`
- `identity.users.unlock` POST `/users/{user}/unlock`
- `identity.users.resetpassword` POST `/users/{user}/reset-password`
- `identity.users.import` POST `/users/import`
- `identity.users.export` GET `/users/export`
- `identity.roles.index` `/roles`
- `identity.roles.create` `/roles/create`
- `identity.roles.edit` `/roles/{role}/edit`
- `identity.roles.clone` POST `/roles/{role}/clone`
- `identity.roles.delegations.index` `/roles/delegations`
- `identity.roles.delegations.create` `/roles/delegations/create`

### 4.4 Admissions
- `admission.applications.index` `/admissions/applications`
- `admission.applications.show` `/admissions/applications/{application}`
- `admission.applications.shortlist` POST `/admissions/applications/{application}/shortlist`
- `admission.applications.reject` POST `/admissions/applications/{application}/reject`
- `admission.applications.export` `/admissions/applications/export`
- `admission.interviews.index` `/admissions/interviews`
- `admission.interviews.schedule` POST `/admissions/interviews`
- `admission.interviews.score` POST `/admissions/interviews/{interview}/score`
- `admission.enrollments.create` `/admissions/enrollments/create`
- `admission.enrollments.idcards.print` POST `/admissions/enrollments/{enrollment}/id-card`
- `admission.public.form` `/admission/apply` (public + captcha)
- `admission.public.payment` `/admission/apply/{application}/pay`
- `admission.public.status` `/admission/apply/{application}/status`

### 4.5 Academic
- `academic.classes.index` `/academic/classes`
- `academic.sections.index` `/academic/sections`
- `academic.subjects.index` `/academic/subjects`
- `academic.subjectgroups.index` `/academic/subject-groups`
- `academic.syllabi.index` `/academic/syllabi`
- `academic.syllabi.upload` POST `/academic/syllabi`
- `academic.syllabi.approve` POST `/academic/syllabi/{syllabus}/approve`
- `academic.lessonplans.index` `/academic/lesson-plans`
- `academic.lessonplans.create` `/academic/lesson-plans/create`
- `academic.lessonplans.progress` POST `/academic/lesson-plans/{lessonPlan}/progress`
- `academic.studentchoices.index` `/academic/student-choices`

### 4.6 Students
- `students.index` `/students`
- `students.create` `/students/create`
- `students.show` `/students/{student}`
- `students.edit` `/students/{student}/edit`
- `students.transfer` POST `/students/{student}/transfer`
- `students.discipline.index` `/students/{student}/discipline`
- `students.idcard` `/students/{student}/id-card`
- `students.import` POST `/students/import`
- `students.export` GET `/students/export`
- `students.alumni.index` `/alumni`

### 4.7 HR / Staff / Payroll
- `hr.employees.index` `/hr/employees`
- `hr.employees.create` `/hr/employees/create`
- `hr.contracts.index` `/hr/contracts`
- `hr.leaves.apply` `/hr/leaves/apply`
- `hr.leaves.approvals` `/hr/leaves/approvals`
- `payroll.structures.index` `/payroll/structures`
- `payroll.payslips.index` `/payroll/payslips`
- `payroll.payslips.generate` POST `/payroll/payslips/generate`
- `payroll.payslips.approve` POST `/payroll/payslips/{payslip}/approve`
- `payroll.payslips.release` POST `/payroll/payslips/{payslip}/release`
- `payroll.advances.index` `/payroll/advances`
- `payroll.tax.certificates` `/payroll/tax-certificates`

### 4.8 Attendance
- `attendance.students.daily` `/attendance/students/daily`
- `attendance.students.period` `/attendance/students/period`
- `attendance.students.report` `/attendance/students/report`
- `attendance.staff.index` `/attendance/staff`
- `attendance.biometric.import` POST `/attendance/biometric/import`
- `attendance.locks.index` `/attendance/locks`

### 4.9 Timetable
- `timetable.routine.index` `/timetable/routine`
- `timetable.routine.builder` `/timetable/routine/builder`
- `timetable.routine.publish` POST `/timetable/routine/publish`
- `timetable.substitution.index` `/timetable/substitutions`
- `timetable.substitution.create` POST `/timetable/substitutions`

### 4.10 Examinations
- `exam.plans.index` `/exams/plans`
- `exam.plans.create` `/exams/plans/create`
- `exam.plans.lock` POST `/exams/plans/{plan}/lock`
- `exam.seatplans.index` `/exams/seat-plans`
- `exam.seatplans.generate` POST `/exams/seat-plans/generate`
- `exam.marks.index` `/exams/marks`
- `exam.marks.entry` `/exams/marks/entry`
- `exam.marks.verify` `/exams/marks/verify`
- `exam.marks.lock` POST `/exams/marks/lock`
- `exam.grading.index` `/exams/grading`
- `exam.results.index` `/exams/results`
- `exam.results.publish` POST `/exams/results/publish`
- `exam.results.hold` POST `/exams/results/hold`
- `exam.transcripts.show` `/exams/transcripts/{student}`

### 4.11 Fees
- `fee.heads.index` `/fees/heads`
- `fee.structures.index` `/fees/structures`
- `fee.structures.assign` POST `/fees/structures/assign`
- `fee.bills.index` `/fees/bills`
- `fee.bills.generate` POST `/fees/bills/generate`
- `fee.payments.index` `/fees/payments`
- `fee.payments.create` `/fees/payments/create`
- `fee.payments.refund` POST `/fees/payments/{payment}/refund`
- `fee.waivers.index` `/fees/waivers`
- `fee.reminders.send` POST `/fees/reminders/send`
- `fee.reports.collection` `/fees/reports/collection`
- `fee.reports.dues` `/fees/reports/dues`

### 4.12 Accounts
- `account.coa.index` `/accounts/coa`
- `account.vouchers.index` `/accounts/vouchers`
- `account.vouchers.create` `/accounts/vouchers/create`
- `account.vouchers.approve` POST `/accounts/vouchers/{voucher}/approve`
- `account.reports.pl` `/accounts/reports/pl`
- `account.reports.balance` `/accounts/reports/balance`
- `account.reports.trial` `/accounts/reports/trial`
- `account.budgets.index` `/accounts/budgets`
- `account.period.close` POST `/accounts/period/close`

### 4.13 Library
- `library.books.index` `/library/books`
- `library.books.create` `/library/books/create`
- `library.books.lookup` GET `/library/books/lookup` (ISBN service)
- `library.issues.index` `/library/issues`
- `library.issues.create` `/library/issues/create`
- `library.issues.return` POST `/library/issues/{issue}/return`
- `library.issues.renew` POST `/library/issues/{issue}/renew`
- `library.fines.index` `/library/fines`
- `library.fines.waive` POST `/library/fines/{fine}/waive`
- `library.digital.index` `/library/digital`

### 4.14 Hostel
- `hostel.buildings.index` `/hostel/buildings`
- `hostel.rooms.index` `/hostel/rooms`
- `hostel.allocations.index` `/hostel/allocations`
- `hostel.allocations.create` POST `/hostel/allocations`
- `hostel.allocations.vacate` POST `/hostel/allocations/{allocation}/vacate`
- `hostel.leaves.index` `/hostel/leaves`
- `hostel.visitors.index` `/hostel/visitors`
- `hostel.mess.menu` `/hostel/mess/menu`
- `hostel.mess.attendance` `/hostel/mess/attendance`

### 4.15 Transport
- `transport.vehicles.index` `/transport/vehicles`
- `transport.drivers.index` `/transport/drivers`
- `transport.routes.index` `/transport/routes`
- `transport.assignments.index` `/transport/assignments`
- `transport.live.index` `/transport/live`
- `transport.fuel.index` `/transport/fuel`

### 4.16 Inventory
- `inventory.items.index` `/inventory/items`
- `inventory.vendors.index` `/inventory/vendors`
- `inventory.grns.index` `/inventory/grns`
- `inventory.grns.create` `/inventory/grns/create`
- `inventory.issues.index` `/inventory/issues`
- `inventory.assets.index` `/inventory/assets`

### 4.17 Communication
- `comm.templates.index` `/comm/templates`
- `comm.broadcasts.index` `/comm/broadcasts`
- `comm.broadcasts.create` `/comm/broadcasts/create`
- `comm.broadcasts.send` POST `/comm/broadcasts/{broadcast}/send`
- `comm.sms.balance` `/comm/sms/balance`
- `comm.sms.topup` POST `/comm/sms/topup`

### 4.18 Notice & Events
- `notice.index` `/notice`
- `notice.create` `/notice/create`
- `notice.publish` POST `/notice/{notice}/publish`
- `events.index` `/events`
- `events.create` `/events/create`
- `events.rsvp` POST `/events/{event}/rsvp`
- `events.gallery` `/events/{event}/gallery`

### 4.19 LMS
- `lms.courses.index` `/lms/courses`
- `lms.courses.create` `/lms/courses/create`
- `lms.lessons.index` `/lms/courses/{course}/lessons`
- `lms.live.index` `/lms/live`
- `lms.live.create` `/lms/live/create`
- `lms.quizzes.index` `/lms/quizzes`
- `lms.quizzes.attempt` `/lms/quizzes/{quiz}/attempt`

### 4.20 Homework
- `homework.index` `/homework`
- `homework.create` `/homework/create`
- `homework.show` `/homework/{assignment}`
- `homework.submit` POST `/homework/{assignment}/submit`
- `homework.grade` POST `/homework/{assignment}/grade`

### 4.21 Documents
- `documents.index` `/documents`
- `documents.upload` POST `/documents/upload`
- `documents.share` POST `/documents/{file}/share`
- `documents.versions` `/documents/{file}/versions`

### 4.22 Reports
- `reports.prebuilt.index` `/reports`
- `reports.prebuilt.show` `/reports/{slug}`
- `reports.custom.index` `/reports/custom`
- `reports.custom.builder` `/reports/custom/builder`
- `reports.schedules.index` `/reports/schedules`

### 4.23 Settings
- `settings.brand` `/settings/brand`
- `settings.locale` `/settings/locale`
- `settings.holidays` `/settings/holidays`
- `settings.gateways` `/settings/gateways` (write hidden behind owner+IT admin)
- `settings.sms` `/settings/sms`
- `settings.notification` `/settings/notification`
- `settings.domain` `/settings/domain`
- `settings.export` `/settings/export`
- `settings.deletion` `/settings/deletion`

### 4.24 Audit
- `audit.activity` `/audit/activity`
- `audit.logins` `/audit/logins`
- `audit.exports` `/audit/exports`
- `audit.legalholds` `/audit/legal-holds`

---

## 5. Parent Portal (parent role; same tenant host)

- `parent.dashboard` `/parent`
- `parent.children.show` `/parent/children/{student}`
- `parent.fees.index` `/parent/children/{student}/fees`
- `parent.fees.pay` POST `/parent/children/{student}/fees/{bill}/pay`
- `parent.attendance.index` `/parent/children/{student}/attendance`
- `parent.results.index` `/parent/children/{student}/results`
- `parent.homework.index` `/parent/children/{student}/homework`
- `parent.notice.index` `/parent/notice`
- `parent.messages.index` `/parent/messages`
- `parent.messages.show` `/parent/messages/{thread}`
- `parent.consents.index` `/parent/consents`

## 6. Student Portal

- `student.dashboard` `/student`
- `student.schedule` `/student/schedule`
- `student.results` `/student/results`
- `student.homework` `/student/homework`
- `student.fees` `/student/fees`
- `student.library` `/student/library`
- `student.leaves` `/student/leaves`

---

## 7. API (Mobile + integrations) — `/api/v1`

Sanctum-protected. Endpoint groups mirror web modules:
- `/api/v1/auth/login`, `/auth/logout`, `/auth/refresh`, `/auth/me`
- `/api/v1/dashboard`
- `/api/v1/students`, `/api/v1/students/{id}`
- `/api/v1/attendance/daily` (POST mark)
- `/api/v1/marks`, `/api/v1/results`
- `/api/v1/fees`, `/api/v1/fees/{bill}/pay`
- `/api/v1/notices`, `/api/v1/events`
- `/api/v1/messages`, `/api/v1/messages/{thread}/reply`
- `/api/v1/homework`
- `/api/v1/library/issue`, `/library/return`
- `/api/v1/transport/live`
- `/api/v1/devices/register`
- `/api/v1/sync/manifest` — returns last-modified timestamps for offline cache hydration

Webhooks (no auth, signed):
- `/webhooks/sslcommerz`
- `/webhooks/bkash`
- `/webhooks/nagad`
- `/webhooks/rocket`
- `/webhooks/stripe`
- `/webhooks/sms-delivery`

---

## 8. Sidebar Menu Schema (drives `config/tenant_menu.php`)

```php
[
  ['key' => 'dashboard', 'label' => 'Dashboard', 'icon' => 'heroicon-home', 'route' => 'dashboard'],
  ['key' => 'admissions', 'label' => 'Admissions', 'icon' => 'heroicon-academic-cap', 'permission' => 'admission.application.list', 'children' => [...]],
  ['key' => 'academic', 'label' => 'Academic', 'icon' => 'heroicon-book-open', 'permission_any' => ['academic.class.view','academic.subject.view'], 'children' => [...]],
  // ... 18 more groups
];
```

The Blade sidebar component (`x-app.sidebar`) walks this tree, hides items with no permission, and highlights based on `route_is()`.

---

## 9. Output Checklist

- [x] URL layout strategy (multi-host)
- [x] Public routes
- [x] SaaS super-admin routes (~30)
- [x] Tenant routes (24 sections, ~250 named routes)
- [x] Parent + Student portals
- [x] API (mobile) routes
- [x] Webhook routes
- [x] Sidebar menu schema

➡️ Proceed to **PHASE 5 — MySQL Schema Engineering**.
