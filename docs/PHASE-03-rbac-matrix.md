# PHASE 3 — Role / Permission Matrix

This phase enumerates every **permission** as `domain.resource.action`, every **role**, the role↔permission mapping, **scope filters**, and the **delegation/temporal** rules. It is the canonical input for `database/seeders/PermissionSeeder.php`, `RoleSeeder.php`, and every `*Policy` class generated in Phase 6.

**Convention:** dot-separated permission names. Wildcards never seeded; expanded explicitly.
**Backend:** `spatie/laravel-permission` with team mode keyed on `tenant_id` (so role assignments are per-tenant).

---

## 1. Permission Naming Convention

```
<domain>.<resource>.<action>[.<qualifier>]
```

Where:
- `domain` ∈ saas, identity, org, admission, academic, attendance, timetable, exam, fee, account, hr, payroll, library, hostel, transport, inventory, comm, notice, lms, homework, doc, report, setting, audit, mobile.
- `action` ∈ view, list, create, update, delete, restore, export, import, approve, publish, lock, unlock, impersonate, configure, assign, void, refund.
- `qualifier` (optional) ∈ own, branch, class, section, subject, sensitive.

**Examples:**
- `fee.payment.create` — record a fee payment
- `fee.payment.refund` — issue refund (high-trust)
- `attendance.daily.update.own` — only own class
- `exam.marks.lock` — exam controller closes entry
- `hr.payslip.approve` — sign-off
- `saas.tenant.impersonate` — super-admin only

---

## 2. Master Permission List (selected — full seed will list all ~430)

### 2.1 SaaS (super-admin scope only)
```
saas.tenant.view
saas.tenant.list
saas.tenant.create
saas.tenant.update
saas.tenant.suspend
saas.tenant.terminate
saas.tenant.impersonate
saas.tenant.export
saas.plan.view
saas.plan.create
saas.plan.update
saas.plan.deprecate
saas.subscription.view
saas.subscription.update
saas.subscription.cancel
saas.invoice.view
saas.invoice.create
saas.invoice.refund
saas.invoice.creditnote
saas.payment.view
saas.payment.reconcile
saas.support.ticket.view
saas.support.ticket.reply
saas.support.ticket.close
saas.lead.view
saas.lead.update
saas.system.audit.view
saas.system.featureflag.update
```

### 2.2 Identity (tenant)
```
identity.user.view
identity.user.list
identity.user.create
identity.user.update
identity.user.delete
identity.user.resetpassword
identity.user.lock
identity.user.unlock
identity.user.session.revoke
identity.role.view
identity.role.create
identity.role.update
identity.role.delete
identity.role.assign
identity.role.delegate
identity.permission.view
identity.permission.assign
identity.2fa.enforce
identity.audit.view
identity.audit.export
```

### 2.3 Organization
```
org.branch.view ... .create .update .delete
org.year.view ... .create .update .lock
org.term.view ... .create .update .lock
org.department.view ... .create .update
```

### 2.4 Admissions
```
admission.application.view
admission.application.list
admission.application.update
admission.application.shortlist
admission.application.reject
admission.application.export
admission.interview.view
admission.interview.schedule
admission.interview.score
admission.enrollment.create
admission.enrollment.idcard.print
admission.fee.collect
```

### 2.5 Academic
```
academic.class.view ... .create .update .delete
academic.section.view ... .create .update
academic.subject.view ... .create .update
academic.syllabus.view ... .upload .approve
academic.lessonplan.view ... .create .approve
academic.studentchoice.view .update
```

### 2.6 Student Lifecycle
```
student.profile.view  .view.sensitive
student.profile.update
student.transfer.create .approve
student.promotion.run
student.alumni.view .update
student.discipline.view .create .approve
```

### 2.7 HR / Staff / Payroll
```
hr.employee.view ... .create .update .terminate
hr.contract.view .create .update
hr.leave.apply .approve.l1 .approve.l2
hr.attendance.view .update
payroll.structure.view .create .update
payroll.payslip.generate .approve .release
payroll.advance.create .approve
payroll.tax.generate
```

### 2.8 Attendance & Timetable
```
attendance.student.view .mark .update.own .lock
attendance.staff.view .mark
timetable.routine.view .create .publish .lock
timetable.substitution.view .create .approve
```

### 2.9 Exams
```
exam.plan.view .create .update .lock
exam.seat.view .generate .publish
exam.marks.view .enter .verify .moderate .lock
exam.grading.view .configure
exam.result.publish .embargo .hold .release
exam.transcript.generate .download
```

### 2.10 Fees
```
fee.head.view .create .update
fee.structure.view .create .update .assign
fee.bill.view .generate .void
fee.payment.create .void .refund
fee.waiver.create .approve
fee.reminder.send
fee.report.view
```

### 2.11 Accounts
```
account.coa.view .create .update
account.voucher.view .create .approve .void
account.report.pl .balance .trial
account.budget.view .create .approve
account.period.close
```

### 2.12 Library / Hostel / Transport / Inventory
```
library.book.view .create .update
library.issue.view .create .return .renew
library.fine.view .waive
hostel.bed.view .allocate .vacate
hostel.leave.apply .approve
transport.route.view .create .update
transport.assign.view .create .update
inventory.item.view .create .update
inventory.grn.view .create .approve
inventory.issue.view .create
```

### 2.13 Communication & Notice
```
comm.template.view .create .update
comm.broadcast.view .create .send .schedule
comm.sms.topup.create
notice.view .create .publish .pin
event.view .create .publish .rsvp
```

### 2.14 LMS / Homework
```
lms.course.view .create .update .publish
lms.lesson.view .create .update
lms.quiz.view .create .grade
homework.assign.create .grade
homework.submission.view.own .view.class
```

### 2.15 Reports / Settings / Audit
```
report.prebuilt.view .export
report.custom.view .create .schedule
setting.brand.view .update
setting.gateway.view .update
setting.holiday.view .update
audit.activity.view .export
audit.export.request.view .approve
```

### 2.16 Mobile
```
mobile.device.view .revoke
mobile.notification.send
```

(Total ~430 permissions in seeder.)

---

## 3. Role Catalog

### 3.1 SaaS Platform Roles (only on super-admin tenant id `0`)
| Role | Scope | Notes |
|---|---|---|
| `super_admin` | All saas.* + identity.* | Platform owner |
| `saas_support` | saas.support.*, saas.tenant.impersonate (read-only flag) | Tier 1/2 support |
| `saas_billing` | saas.invoice.*, saas.payment.*, saas.subscription.view | Finance |
| `saas_sales` | saas.lead.*, saas.tenant.create | Onboarding |

### 3.2 Tenant Roles (default seeded per tenant on creation)

| Role | Description | Default permission groups |
|---|---|---|
| `owner` | School owner / director | All tenant-level |
| `principal` | Top academic | Academic, exam, attendance, hr.view, fee.view, report, notice, comm |
| `vice_principal` | Section-scoped academic | principal minus hr/fee write |
| `dept_head` | Subject group head | Academic + exam.marks.verify (subject-scoped) |
| `class_teacher` | Homeroom + attendance | Attendance.mark.own, marks.enter (own subjects), notice.create (own class), parent message |
| `teacher` | Subject teacher | Marks.enter (own subjects), homework, lesson plan |
| `exam_controller` | Exam ops | exam.* + grading.* + result.publish |
| `accountant` | Bursar | fee.* + account.* + payroll.view |
| `senior_accountant` | Bursar+ | accountant + account.voucher.approve, fee.refund |
| `hr_manager` | HR | hr.* + payroll.payslip.generate (not approve) |
| `librarian` | Library | library.* |
| `hostel_warden` | Hostel | hostel.* |
| `transport_manager` | Transport | transport.* |
| `inventory_manager` | Inventory | inventory.* |
| `receptionist` | Front desk | visitor, complaint, call_log, postal |
| `it_admin` | Per-school IT | identity.user.*, setting.* (except gateway), audit.view, doc.* |
| `counselor` | Wellbeing | counseling.session.create, behavior.*, student.profile.view (no sensitive) |
| `health_officer` | Nurse | medical.*, student.profile.view (no sensitive other than medical) |
| `student` | Self | own schedule, own marks, own fees, own library, own assignments |
| `parent` | Linked children | child schedule, marks, fees, attendance, messages |
| `applicant` | Pre-enroll | application.create.own, application.view.own |

### 3.3 Custom roles
Any tenant `owner` or `it_admin` may clone any built-in role into a custom one and edit. Custom roles are tenant-scoped and never exposed to other tenants.

---

## 4. Scope Filters

Permissions can be **scoped** beyond tenant:

| Scope kind | Example permission | Filter applied |
|---|---|---|
| `branch` | `attendance.student.mark` | `branch_id ∈ user.branch_ids` |
| `class` | `exam.marks.enter` | `class_id ∈ user.assigned_class_ids` |
| `section` | `attendance.student.mark` | `section_id ∈ user.assigned_section_ids` |
| `subject` | `exam.marks.enter` | `subject_id ∈ user.assigned_subject_ids` |
| `own` | `student.profile.view.own` | `student_id = user.student_id` (or via parent link) |

Scope is enforced inside Policies AND query-builder global scopes:

```php
// app/Support/ScopedQuery.php
public function applyClassScope(Builder $q, User $u): Builder {
    if ($u->hasRole('class_teacher')) {
        return $q->whereIn('class_id', $u->classTeacherClassIds());
    }
    return $q;
}
```

---

## 5. Delegation & Temporal Rules

* `role_delegations` table: `delegator_user_id`, `delegate_user_id`, `role_id`, `starts_at`, `ends_at`, `reason`.
* Middleware `ResolveDelegations` activates delegated permissions during the window.
* Audit logs record actions taken under delegation with `acting_as` field.
* Auto-revoke job runs hourly to purge expired.

Example: Principal on leave delegates to Vice Principal for 5 days.

---

## 6. Sensitive-Action Two-Person Rule

Some actions require a second approver:
- `fee.payment.refund`
- `fee.waiver.approve`
- `account.voucher.approve` (voucher > BDT 50,000 configurable)
- `student.profile.delete`
- `exam.marks.moderate`

Implemented via `app/Support/Approvals/TwoPersonGuard.php` that requires both `actor_id` and `approver_id` on the action's request DTO and checks they are distinct & both have permission.

---

## 7. Permission Matrix (excerpt)

| Permission ↓ / Role → | owner | principal | class_teacher | teacher | accountant | parent | student |
|---|:-:|:-:|:-:|:-:|:-:|:-:|:-:|
| identity.user.create | ✓ | | | | | | |
| academic.class.create | ✓ | ✓ | | | | | |
| attendance.student.mark | ✓ | ✓ | ✓ (own) | | | | |
| exam.marks.enter | ✓ | ✓ | ✓ (own subj) | ✓ (own subj) | | | |
| exam.result.publish | ✓ | ✓ | | | | | |
| fee.payment.create | ✓ | | | | ✓ | | |
| fee.payment.refund | ✓ | | | | (with approver) | | |
| comm.broadcast.send | ✓ | ✓ | | | | | |
| notice.publish | ✓ | ✓ | ✓ (own class) | | | | |
| report.prebuilt.view | ✓ | ✓ | ✓ (scoped) | ✓ (scoped) | ✓ (fin) | | |
| parent.message.send | | | ✓ | ✓ | | ✓ | |
| student.profile.view.sensitive | ✓ | ✓ (with reason log) | | | | (own child) | (self) |

(Full matrix is generated programmatically from seeders.)

---

## 8. Seeding Strategy

* `PermissionSeeder` — all ~430 permissions, idempotent (`firstOrCreate`).
* `RoleSeeder` — built-in roles + their default permission set.
* `TenantBootstrapper` — service called on tenant creation to copy global role templates into the new tenant team scope.
* CI test `tests/Feature/Rbac/MatrixTest.php` asserts: every permission referenced in any controller via `authorize(...)` exists in seeder; every role can be assigned.

---

## 9. UI Surface

* `/admin/roles` — list, create, clone, edit (toggle permissions tree).
* `/admin/users/{id}/permissions` — show effective permissions including delegations & scopes.
* `/admin/audit/permissions` — diff log of role changes.

---

## 10. Output Checklist

- [x] Permission naming convention
- [x] Master permission list outline (~430)
- [x] SaaS roles
- [x] Tenant roles (built-in)
- [x] Scope filter design
- [x] Delegation rules
- [x] Two-person approvals
- [x] Sample matrix
- [x] Seeding plan
- [x] UI surface

➡️ Proceed to **PHASE 4 — Page Tree**.
