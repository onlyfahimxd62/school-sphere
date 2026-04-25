# PHASE 5 — Enterprise MySQL Schema Engineering

This phase locks the **physical database design**: naming conventions, ID strategy, common column set, indexing and FK rules, the full table catalog, and the **migration order**. Every entity from Phase 2 has a row here.

**Engine:** InnoDB, `utf8mb4_0900_ai_ci` (MySQL 8) with fallback `utf8mb4_unicode_ci` for older MariaDB.
**Time zone:** All timestamps stored UTC, rendered Asia/Dhaka in app.
**Money:** `DECIMAL(12,2)` for amounts, `DECIMAL(15,4)` for FX rates. Currency code on every monetary table.

---

## 1. Naming & Style Conventions

| Concern | Rule |
|---|---|
| Table name | snake_case, plural (`students`, `fee_payments`) |
| PK | `id BIGINT UNSIGNED AUTO_INCREMENT` (Eloquent default) |
| Public ID | `ulid CHAR(26) UNIQUE` for any entity exposed in URLs (no leaky auto-increments) |
| Tenant col | `tenant_id BIGINT UNSIGNED NOT NULL` on every tenant-scoped table; first column after `id` |
| Audit cols | `created_at`, `updated_at` (Laravel timestamps), `deleted_at` (soft delete on critical tables only), `created_by`, `updated_by`, `deleted_by` (FK users.id, nullable) |
| FK col | `<entity>_id` (singular). Compound: `parent_student_id` etc. |
| Polymorphic | Avoid where possible. If used: `*_type` + `*_id` named like `recordable_type/id` |
| Boolean | `TINYINT(1)` with default; column name `is_*` or `has_*` |
| Status | `ENUM`-like via `VARCHAR(32)` + check constraint or PHP enum casting |
| Unique | composite must start with `tenant_id` |
| Index | name pattern `idx_<table>_<cols>`; FK indexes auto |
| Charset | `utf8mb4` everywhere; collation: `0900_ai_ci` MySQL 8, fallback `unicode_ci` |
| File path | stored as relative path under `storage/tenants/{tenant_id}/...` |
| Encrypted | sensitive fields use Eloquent `encrypted` cast; column type `TEXT` |

### Common columns macro
```php
Schema::create('xxx', function (Blueprint $t) {
    $t->id();
    $t->foreignId('tenant_id')->constrained()->cascadeOnDelete()->index();
    $t->ulid('ulid')->unique();
    // ... domain columns ...
    $t->foreignId('created_by')->nullable()->constrained('users');
    $t->foreignId('updated_by')->nullable()->constrained('users');
    $t->timestamps();
    $t->softDeletes();
    $t->index(['tenant_id', 'created_at']);
});
```

A helper trait `Database\Migrations\TenantTable` and macro `Blueprint::tenantStandard()` is added to avoid repetition.

---

## 2. Migration Order

Order matters because of FK constraints. Migrations are dated to enforce order; numbering reserves space:

```
2024_01_01_000001  saas: create_tenants_table
2024_01_01_000002  saas: create_plans_table
2024_01_01_000003  saas: create_subscriptions_table
2024_01_01_000004  saas: create_saas_invoices_table
2024_01_01_000005  saas: create_saas_payments_table
2024_01_01_000006  saas: create_support_tickets_table
2024_01_01_000007  saas: create_leads_table

2024_02_01_000001  identity: create_users_table (Laravel default modified for tenant)
2024_02_01_000002  identity: create_password_reset_tokens_table
2024_02_01_000003  identity: create_personal_access_tokens_table (sanctum)
2024_02_01_000004  identity: create_permission_tables (spatie)
2024_02_01_000005  identity: add_team_columns_to_permission_tables
2024_02_01_000006  identity: create_role_delegations_table
2024_02_01_000007  identity: create_login_attempts_table
2024_02_01_000008  identity: create_user_sessions_table
2024_02_01_000009  identity: create_user_devices_table
2024_02_01_000010  identity: create_two_factor_secrets_table
2024_02_01_000011  identity: create_activity_logs_table

2024_03_01_000001  org: create_branches_table
2024_03_01_000002  org: create_academic_years_table
2024_03_01_000003  org: create_terms_table
2024_03_01_000004  org: create_departments_table
2024_03_01_000005  org: create_holiday_calendars_table

2024_04_01_*       admission: applications, application_documents, interviews, screening_results, enrollments, id_cards
2024_05_01_*       academic: classes, sections, subjects, subject_groups, class_subjects, student_subject_choices, syllabi, lesson_plans
2024_06_01_*       student: students, student_guardians, parents, parent_student_links, student_transfers, student_promotions, student_disciplines, alumni
2024_07_01_*       hr: employees, employee_contracts, employee_documents, employee_qualifications, leave_types, leave_applications, leave_approvals, leave_accruals, separations
2024_08_01_*       payroll: salary_structures, salary_components, salary_assignments, payslips, payslip_items, salary_advances, tax_certificates
2024_09_01_*       attendance: student_attendance, period_attendance, staff_attendance, attendance_locks, biometric_imports
2024_10_01_*       timetable: time_slots, day_schedules, routines, routine_entries, substitutions
2024_11_01_*       exam: exams, exam_subjects, exam_components, seat_plans, seat_plan_entries, invigilator_assignments, marks, marks_revisions, grading_schemes, grading_bands, subject_grading_overrides, result_publications, result_holds, marksheet_templates, marksheets, transcripts
2024_12_01_*       fee: fee_heads, fee_structures, fee_structure_items, scholarships, fee_bills, fee_bill_items, fee_payments, fee_receipts, fee_waivers, fee_refunds, cheque_clearings, fee_reminders
2025_01_01_*       account: chart_of_accounts, vouchers, voucher_lines, period_closures, budgets, budget_lines, tax_rates
2025_02_01_*       library: book_categories, books, book_copies, book_issues, book_holds, book_fines, digital_books, digital_views
2025_03_01_*       hostel: hostel_buildings, hostel_rooms, hostel_beds, hostel_allocations, hostel_waitlist, room_damages, hostel_visitors, hostel_leaves, mess_menus, mess_attendance, mess_vendors
2025_04_01_*       transport: vehicles, drivers, vehicle_documents, fuel_logs, maintenance_logs, routes, stops, route_stops, student_transports, vehicle_locations, geofences, geofence_events
2025_05_01_*       inventory: items, item_categories, vendors, store_locations, grns, grn_lines, stock_issues, asset_register, depreciation_runs
2025_06_01_*       comm: comm_channels, comm_credentials, comm_templates, comm_template_versions, comm_broadcasts, comm_recipients, comm_delivery_logs, sms_quotas, sms_topups
2025_07_01_*       notice: notices, notice_acknowledgements, events, event_rsvps, event_galleries
2025_08_01_*       lms: courses, course_lessons, course_resources, live_classes, live_attendance, quizzes, questions, question_options, attempts, attempt_answers
2025_09_01_*       homework: assignments, assignment_submissions, assignment_grades, rubrics, rubric_scores
2025_10_01_*       front_desk: visitors, complaints, call_logs, postals, lost_items
2025_11_01_*       wellbeing: medical_records, prescriptions, counseling_sessions, behavior_incidents
2025_12_01_*       documents: doc_folders, doc_files, doc_versions, doc_shares
2026_01_01_*       reports: saved_reports, report_schedules, report_runs
2026_02_01_*       settings: tenant_settings, brand_assets, notification_preferences, app_versions
2026_03_01_*       audit: export_requests, deletion_requests, legal_holds
2026_04_01_*       mobile: mobile_devices, push_tokens
```

Total tables: **~165**.

---

## 3. Core Table Specifications (excerpt)

### 3.1 `tenants`
| col | type | notes |
|---|---|---|
| id | BIGINT | |
| ulid | CHAR(26) | |
| name | VARCHAR(255) | |
| subdomain | VARCHAR(63) | UNIQUE |
| custom_domain | VARCHAR(255) | NULL UNIQUE |
| status | VARCHAR(32) | trial/active/past_due/suspended/terminated |
| plan_id | FK plans | |
| trial_ends_at | DATETIME | NULL |
| owner_user_id | FK users | NULL until owner created |
| timezone | VARCHAR(64) | default Asia/Dhaka |
| locale | VARCHAR(8) | bn or en |
| currency | CHAR(3) | BDT |
| logo_path | VARCHAR(255) | NULL |
| primary_color | VARCHAR(7) | hex |
| feature_flags | JSON | overrides |
| meta | JSON | |
| timestamps + softDeletes | | |

Indexes: `subdomain`, `custom_domain`, `status`.

### 3.2 `users`
| col | type | notes |
|---|---|---|
| id | BIGINT | |
| ulid | CHAR(26) | UNIQUE |
| tenant_id | FK tenants | NULL **only** for super_admin tenant=0 row |
| name | VARCHAR(150) | |
| email | VARCHAR(190) | |
| email_verified_at | DATETIME | |
| phone | VARCHAR(20) | |
| phone_verified_at | DATETIME | |
| password | VARCHAR(255) | bcrypt |
| remember_token | VARCHAR(100) | |
| locale | VARCHAR(8) | NULL → tenant default |
| timezone | VARCHAR(64) | NULL → tenant default |
| avatar_path | VARCHAR(255) | NULL |
| is_active | TINYINT(1) | |
| locked_until | DATETIME | NULL |
| failed_login_count | INT | |
| password_changed_at | DATETIME | |
| last_login_at | DATETIME | |
| user_type | VARCHAR(32) | staff / student / parent / saas |
| linked_student_id | BIGINT | NULL FK students.id (for student-type users) |

Unique: `(tenant_id, email)`. Non-unique index on `phone`.

### 3.3 `password_history`
`user_id, password_hash, created_at`. Last 5 enforced.

### 3.4 `login_attempts`
`tenant_id, email, ip, user_agent, succeeded, attempted_at`. Used for lockout + audit.

### 3.5 `activity_logs` (immutable, hash-chained)
| col | type | notes |
|---|---|---|
| id | BIGINT | |
| tenant_id | FK | |
| user_id | FK users | NULL (system action) |
| impersonator_user_id | FK users | NULL |
| event | VARCHAR(64) | e.g. fee.payment.create |
| subject_type | VARCHAR(120) | model class |
| subject_id | BIGINT | |
| properties | JSON | before/after diff |
| ip | VARCHAR(45) | |
| user_agent | VARCHAR(255) | |
| prev_hash | CHAR(64) | sha256 of previous row |
| hash | CHAR(64) | sha256 of this row |
| occurred_at | DATETIME | |

Insert-only. No update/delete (DB privilege restricted in deploy doc).

### 3.6 `branches`
`id, tenant_id, ulid, code, name, address, phone, email, principal_user_id, timezone, is_active, meta JSON`. Unique `(tenant_id, code)`.

### 3.7 `academic_years`
`id, tenant_id, branch_id, name, starts_on, ends_on, is_current, locked_at, locked_by_user_id`. Unique `(tenant_id, branch_id, name)`.

### 3.8 `terms`
`id, tenant_id, academic_year_id, name, starts_on, ends_on, weight DECIMAL(5,2), locked_at`.

### 3.9 `classes`
`id, tenant_id, branch_id, code, name, level INT, capacity INT, fee_structure_id NULL`. e.g. Class 1, Class 6.

### 3.10 `sections`
`id, tenant_id, class_id, code, name, capacity, class_teacher_user_id NULL`. e.g. 6-A.

### 3.11 `subjects`
`id, tenant_id, code, name, type ENUM(theory,practical,optional,additional), is_language, default_pass_marks INT, default_total_marks INT, group_id NULL`.

### 3.12 `class_subjects`
`id, tenant_id, class_id, subject_id, is_compulsory, max_marks_total`. UNIQUE `(class_id, subject_id)`.

### 3.13 `students`
| col | type | notes |
|---|---|---|
| id | BIGINT | |
| ulid | CHAR(26) | URL-safe id |
| tenant_id | FK | |
| branch_id | FK | |
| admission_no | VARCHAR(40) | UNIQUE per tenant |
| roll_no | VARCHAR(20) | per (year, section) unique |
| user_id | FK users | NULL |
| first_name | VARCHAR(80) | |
| last_name | VARCHAR(80) | |
| name_bn | VARCHAR(160) | Bengali name |
| dob | DATE | |
| gender | ENUM | male/female/other |
| blood_group | VARCHAR(5) | |
| religion | VARCHAR(40) | |
| nationality | VARCHAR(60) | |
| birth_cert_no | VARCHAR(50) | |
| nid | VARCHAR(20) | for older students |
| photo_path | VARCHAR(255) | |
| current_class_id | FK | |
| current_section_id | FK | |
| academic_year_id | FK | |
| admission_date | DATE | |
| status | VARCHAR(32) | active/transferred/passed_out/dropped |
| father_name | VARCHAR(150) | |
| mother_name | VARCHAR(150) | |
| guardian_phone | VARCHAR(20) | |
| address | TEXT | |
| meta | JSON | |
| medical_summary_encrypted | TEXT | encrypted cast |

Composite indexes: `(tenant_id, current_class_id, current_section_id)`, `(tenant_id, academic_year_id)`, `(tenant_id, status)`.

### 3.14 `parents`
`id, tenant_id, ulid, user_id NULL, name, phone, email, occupation, relationship`.

### 3.15 `parent_student_links`
`id, tenant_id, parent_id, student_id, relation ENUM(father,mother,guardian,other), is_primary`. UNIQUE `(tenant_id, parent_id, student_id)`.

### 3.16 `employees`
Like students but for staff: `joining_date, designation, department_id, branch_id, employment_type, contract_id_active`.

### 3.17 `attendance.student_attendance`
`id, tenant_id, branch_id, class_id, section_id, student_id, attendance_date DATE, status ENUM(present,absent,late,half_day,leave,holiday), check_in TIME NULL, marked_by_user_id, meta JSON, locked_at`. UNIQUE `(student_id, attendance_date)`. Partition hint by year on VPS.

### 3.18 `exam.exams`
`id, tenant_id, branch_id, academic_year_id, term_id, name, code, type ENUM(class_test,mid,final,improvement), starts_on, ends_on, weight_in_final, status, locked_at`.

### 3.19 `exam.marks`
`id, tenant_id, exam_id, exam_subject_id, student_id, theory DECIMAL(6,2) NULL, practical DECIMAL(6,2) NULL, internal DECIMAL(6,2) NULL, total DECIMAL(6,2) GENERATED ALWAYS, grade VARCHAR(4), gp DECIMAL(4,2), is_absent, is_locked, entered_by, verified_by, moderated_by`. UNIQUE `(exam_id, exam_subject_id, student_id)`.

### 3.20 `fee.fee_bills`
`id, tenant_id, ulid, branch_id, student_id, period_year, period_month, due_date, total_amount, paid_amount, balance, status ENUM(open,partial,paid,void,overdue), late_fee_applied, generated_at`. UNIQUE `(student_id, period_year, period_month)`.

### 3.21 `fee.fee_payments`
`id, tenant_id, ulid, fee_bill_id NULL (some payments cover multiple bills via items), student_id, amount, currency CHAR(3), method ENUM(cash,cheque,online,bkash,nagad,rocket,sslcommerz,stripe), gateway_txn_id, receipt_no UNIQUE, paid_at, recorded_by_user_id, meta JSON, status ENUM(pending,success,failed,refunded)`.

### 3.22 `fee.fee_payment_allocations`
`id, fee_payment_id, fee_bill_id, allocated_amount`. Many-to-many for partial payments across multiple bills.

### 3.23 `comm.comm_broadcasts`
`id, tenant_id, channel ENUM(sms,email,push,in_app), template_id, audience JSON (segment definition), scheduled_at, sent_at, status, total, sent, failed, opened, clicked`.

### 3.24 `comm.sms_quotas`
`tenant_id PRIMARY, period_year, period_month, plan_quota, used, topup, balance GENERATED`. Reset on cycle.

(Full table specs continue in code via migration files. The above is enough to validate cross-table relationships.)

---

## 4. Indexing Discipline

* Every FK column: index (auto via `constrained()`).
* Every status/date column used in dashboards: index `(tenant_id, status, date)`.
* Reporting tables: covering indexes for top-3 queries.
* Avoid over-indexing on write-heavy tables (`student_attendance`, `marks`).
* `activity_logs`: index `(tenant_id, occurred_at DESC)` only; queries paginate by time.

---

## 5. Foreign Key Discipline

* `cascadeOnDelete()` only when child row is meaningless without parent (e.g., `voucher_lines` on `vouchers`).
* Otherwise `nullOnDelete()` or `restrictOnDelete()`.
* Cross-tenant FK is impossible by design (every FK is within the same tenant_id; a check constraint or trigger ensures it on critical tables).

---

## 6. Soft Delete Policy

| Table family | Soft delete? |
|---|---|
| Financial (vouchers, payments, payslips) | **NO** — void/reverse instead |
| Students, employees, parents | YES — anonymize on hard delete |
| Audit logs | NO — append-only |
| Settings, lookups | YES |
| Operational (attendance, marks) | NO — corrections logged |

---

## 7. Partitioning / Sharding Notes (VPS only)

* `student_attendance` — RANGE partition by `attendance_date` yearly.
* `activity_logs` — RANGE partition by `occurred_at` quarterly.
* Beyond ~50K students per tenant, consider DB-per-tenant migration (codebase ready via `TenantContext`).

---

## 8. Reference Data Seeders

* `countries`
* `bd_districts`, `bd_upazilas`, `bd_unions`
* `religions`
* `relationships`
* `currencies`
* `languages`
* `bd_education_boards` (Dhaka, Cumilla, Chittagong, ...)
* `subject_templates` (NCTB-aligned)
* `grading_schemes` (BD GPA-5 default)

---

## 9. Output Checklist

- [x] Conventions locked (charset, ULID, audit cols)
- [x] Migration order (~165 tables across 27 modules)
- [x] Core table specs documented
- [x] Indexing discipline
- [x] FK / soft-delete / partition policies
- [x] Reference data list

➡️ Proceed to **PHASE 6 — Laravel folder architecture and code generation**.
