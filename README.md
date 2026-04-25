# School Sphere Ecosystem

Multi-tenant SaaS ERP + Education Operating System for schools and
colleges in Bangladesh. One platform, unlimited campuses, isolated
tenants.

> **Status**: Phase-15 ready (architecture + schema + RBAC + auth + API
> + payments + queue + UI scaffold + cPanel/VPS deployment runbook).
> Concrete CRUD screens for each module are scaffolded as wired-up
> placeholders ready for sequential implementation.

---

## What's inside

| Layer            | Stack                                                    |
| ---------------- | -------------------------------------------------------- |
| Backend          | **Laravel 10 LTS**, PHP 8.2                              |
| Database         | **MySQL 8.0** / MariaDB 10.6, single shared DB + tenant_id |
| Frontend         | Blade + Livewire 3 + Alpine.js + Tailwind 3              |
| Mobile           | Flutter 3.24+ (Dart 3.5+) with Sanctum                   |
| Queue/Cache      | Database driver (cPanel-friendly), pluggable Redis on VPS |
| Auth             | Sessions + Sanctum + 2FA (TOTP + recovery codes)         |
| RBAC             | spatie/permission, **435** permissions, **22** built-in tenant roles + **4** SaaS roles |
| Audit            | spatie/activitylog (per-tenant log channel)              |
| i18n             | বাংলা + English (Asia/Dhaka)                              |
| Payments         | bKash + Nagad + Rocket + SSLCommerz + Stripe             |
| SMS              | SSL Wireless + BulkSMSBD (pluggable)                     |

### Schema

**234 MySQL tables** across **27 modules**:
admission, academic, attendance, exam, fees, payroll, library,
hostel, transport, inventory, communication, LMS, front desk,
wellbeing, documents, reporting, …

See [`docs/PHASE-05-database.md`](docs/PHASE-05-database.md) for the
full ER catalog and naming conventions.

### Architecture docs

- [`docs/PHASE-01-product-analysis.md`](docs/PHASE-01-product-analysis.md) — vision, stakeholders, NFRs
- [`docs/PHASE-02-modules.md`](docs/PHASE-02-modules.md) — 31 bounded contexts, ~150 entities
- [`docs/PHASE-03-rbac-matrix.md`](docs/PHASE-03-rbac-matrix.md) — full permission catalog
- [`docs/PHASE-04-page-tree.md`](docs/PHASE-04-page-tree.md) — every named route
- [`docs/PHASE-05-database.md`](docs/PHASE-05-database.md) — schema spec
- [`docs/PHASE-12-deployment.md`](docs/PHASE-12-deployment.md) — cPanel + VPS runbook

---

## 1. Local Setup

### Prerequisites

- PHP 8.2 with extensions: `bcmath, ctype, curl, dom, fileinfo, gd, intl, mbstring, mysqli, openssl, pdo_mysql, tokenizer, xml, zip`
- Composer 2.6+
- MySQL 8 / MariaDB 10.6
- Node 18+ (only for asset builds)

### Install

```bash
git clone <your-fork-url> school-sphere
cd school-sphere

cp .env.example .env

composer install
php artisan key:generate

# Create the database (cPanel: use the MySQL Databases UI).
mysql -u root -p -e "CREATE DATABASE school_sphere CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mysql -u root -p -e "CREATE USER 'school'@'%' IDENTIFIED BY 'school'; GRANT ALL ON school_sphere.* TO 'school'@'%'; FLUSH PRIVILEGES;"

php artisan migrate --seed
php artisan storage:link

# Frontend (optional but recommended)
npm install && npm run build
```

### Run

```bash
php artisan serve --host=schoolsphere.test --port=8000
```

Add `127.0.0.1 schoolsphere.test demo.schoolsphere.test` to `/etc/hosts`
so subdomain-based tenant resolution works locally.

### Demo logins

| Surface             | URL                                       | Email                              | Password   |
| ------------------- | ----------------------------------------- | ---------------------------------- | ---------- |
| SaaS super-admin    | `http://schoolsphere.test:8000/saas/dashboard` | `admin@schoolsphere.test`          | `password` |
| Tenant owner (demo) | `http://demo.schoolsphere.test:8000/dashboard` | `owner@demo.schoolsphere.test`     | `password` |

---

## 2. Useful Artisan Commands

```bash
php artisan migrate:fresh --seed   # rebuild DB with demo tenant
php artisan route:list             # 130+ named routes
php artisan tinker                 # REPL
php artisan queue:work             # queue worker (use schedule:run on cPanel)
php artisan schedule:run           # one-shot cron tick
php artisan storage:link
php artisan optimize               # config + route + view cache
```

---

## 3. Deployment

The full cPanel deployment runbook lives at
[`docs/PHASE-12-deployment.md`](docs/PHASE-12-deployment.md). Headlines:

- App lives in `/home/<cpuser>/school-sphere/` (NOT under `public_html`).
- `public_html/index.php` shims `require '../school-sphere/public/index.php'`.
- Single cron entry every minute drives the queue + scheduler:
  ```
  * * * * * cd /home/<cpuser>/school-sphere && /usr/local/bin/php82 artisan schedule:run >> storage/logs/cron.log 2>&1
  ```
- Wildcard SSL: AutoSSL or Let's Encrypt for `*.schoolsphere.example.com`.

VPS section covers Nginx + PHP-FPM + systemd queue workers and Redis
swap-in.

---

## 4. Module Map

| # | Module          | Routes prefix         | Key tables                                   |
| - | --------------- | --------------------- | -------------------------------------------- |
| 1 | Tenancy         | `/saas/*`             | `tenants`, `plans`, `subscriptions`          |
| 2 | Identity        | `/login`, `/2fa`      | `users`, `roles`, `permissions`              |
| 3 | Org             | `/org/*`              | `branches`, `academic_years`, `terms`        |
| 4 | Academic        | `/academic/*`         | `classes`, `sections`, `subjects`            |
| 5 | Students        | `/students/*`         | `students`, `parents`, `student_parent_links`|
| 6 | Admissions      | `/admissions/*`       | `applications`, `interviews`, `enrollments`  |
| 7 | HR              | `/hr/*`               | `employees`, `contracts`, `qualifications`   |
| 8 | Payroll         | `/payroll/*`          | `payslips`, `salary_structures`              |
| 9 | Attendance      | `/attendance/*`       | `student_attendance`, `staff_attendance`     |
|10 | Timetable       | `/timetable/*`        | `routines`, `routine_entries`, `time_slots`  |
|11 | Exams           | `/exams/*`            | `exams`, `marks`, `transcripts`              |
|12 | Fees            | `/fees/*`             | `fee_bills`, `fee_payments`, `scholarships`  |
|13 | Accounts        | `/accounts/*`         | `chart_of_accounts`, `vouchers`, `budgets`   |
|14 | Library         | `/library/*`          | `books`, `book_issues`                       |
|15 | Hostel          | `/hostel/*`           | `hostels`, `rooms`, `mess_attendance`        |
|16 | Transport       | `/transport/*`        | `vehicles`, `transport_routes`               |
|17 | Inventory       | `/inventory/*`        | `items`, `grns`, `assets`                    |
|18 | Communication   | `/communication/*`    | `templates`, `broadcasts`, `sms_logs`        |
|19 | Notices         | `/notices/*`          | `notices`, `events`                          |
|20 | LMS             | `/lms/*`              | `courses`, `lessons`, `quizzes`              |
|21 | Front Desk      | `/frontdesk/*`        | `visitors`, `complaints`, `postals`          |
|22 | Wellbeing       | `/wellbeing/*`        | `medical_records`, `counseling`              |
|23 | Documents       | `/documents/*`        | `doc_folders`, `doc_files`                   |
|24 | Reports         | `/reports/*`          | (live queries; no tables)                    |
|25 | Mobile API      | `/api/v1/*`           | `personal_access_tokens`, `user_devices`     |
|26 | Payments        | `/api/v1/webhooks/*`  | `fee_payments`, `gateway_logs`               |
|27 | Settings        | `/settings/*`         | `tenant_settings`, `app_versions`            |

---

## 5. ZIP Assembly

To produce a zip you can ship via cPanel File Manager:

```bash
cd /home/ubuntu
# Optional: clear caches before zipping
( cd school-sphere && php artisan optimize:clear && rm -rf node_modules vendor public/build )

zip -r school-sphere-$(date +%Y%m%d).zip school-sphere \
  -x 'school-sphere/storage/logs/*' \
  -x 'school-sphere/storage/framework/cache/data/*' \
  -x 'school-sphere/storage/framework/sessions/*' \
  -x 'school-sphere/storage/framework/views/*' \
  -x 'school-sphere/.env' \
  -x 'school-sphere/.git/*' \
  -x 'school-sphere/node_modules/*' \
  -x 'school-sphere/vendor/*'
```

After uploading + unzipping on cPanel:

1. Run `composer install --no-dev --optimize-autoloader`.
2. `cp .env.example .env` and edit `DB_*`, `MAIL_*`, gateway secrets.
3. `php artisan key:generate --force`.
4. `php artisan migrate --force --seed`.
5. `php artisan storage:link`.
6. `php artisan config:cache && php artisan route:cache && php artisan view:cache`.
7. Add the cron entry from §3.

---

## 6. License

Proprietary — © 2026 School Sphere Ecosystem. All rights reserved.
