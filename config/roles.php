<?php

declare(strict_types=1);

/**
 * Built-in role catalog. Used by RoleSeeder to create the canonical roles
 * for every tenant. The matrix is wildcard-aware: "students.*" expands to
 * every permission whose key starts with "students.".
 *
 * SaaS-level roles live under the "saas" key and are seeded only on the
 * super-admin team (team_id = NULL).
 */

return [

    'saas' => [
        'super_admin' => ['*'],

        'platform_operator' => [
            'tenants.*', 'plans.view', 'subscriptions.*', 'saas_invoices.*',
            'saas_payments.*', 'saas_support.*', 'saas_leads.*',
        ],

        'support_agent' => [
            'tenants.view', 'tenants.impersonate', 'saas_support.*',
            'saas_invoices.view', 'saas_payments.view', 'subscriptions.view',
        ],

        'billing_agent' => [
            'tenants.view', 'subscriptions.*', 'saas_invoices.*', 'saas_payments.*',
        ],
    ],

    'tenant' => [

        'owner' => ['*'],

        'principal' => [
            'users.view', 'users.create', 'users.update',
            'roles.view', 'roles.assign', 'role_delegations.*',
            'branches.view', 'academic_years.*', 'terms.*', 'departments.*', 'holidays.*',
            'classes.*', 'sections.*', 'subjects.*', 'class_subjects.*',
            'syllabus.*', 'lesson_plans.*',
            'students.*', 'parents.*', 'student_disciplines.*', 'id_cards.*',
            'applications.*', 'interviews.*', 'enrollments.*',
            'employees.*', 'contracts.*', 'qualifications.*',
            'leaves.*', 'leave_types.*',
            'student_attendance.*', 'staff_attendance.*', 'biometric_imports.*', 'attendance_locks.*',
            'time_slots.*', 'routines.*', 'substitutions.*',
            'grading_schemes.*', 'exams.*', 'exam_subjects.*', 'marks.*', 'mark_revisions.*',
            'transcripts.*', 'seat_plans.*',
            'fee_heads.view', 'fee_structures.view', 'fee_bills.view', 'fee_payments.view',
            'scholarships.*', 'waivers.approve',
            'notices.*', 'events.*', 'galleries.*',
            'visitors.*', 'complaints.*',
            'reports.*',
            'settings.view', 'brand.view',
        ],

        'vice_principal' => [
            'students.*', 'parents.*', 'student_disciplines.*',
            'employees.view', 'employees.update',
            'student_attendance.*', 'staff_attendance.view',
            'time_slots.view', 'routines.*', 'substitutions.*',
            'exams.*', 'marks.view', 'marks.approve', 'transcripts.*',
            'notices.*', 'events.*', 'complaints.*',
            'reports.run', 'reports.export',
        ],

        'academic_coordinator' => [
            'classes.*', 'sections.*', 'subjects.*', 'class_subjects.*',
            'syllabus.*', 'lesson_plans.*',
            'time_slots.*', 'routines.*', 'substitutions.*',
            'exams.*', 'exam_subjects.*', 'marks.view', 'marks.approve',
            'reports.run', 'reports.export',
        ],

        'admission_officer' => [
            'applications.*', 'interviews.*', 'enrollments.*',
            'students.create', 'students.view', 'parents.*',
            'reports.run',
        ],

        'exam_controller' => [
            'grading_schemes.*', 'exams.*', 'exam_subjects.*',
            'marks.view', 'marks.approve', 'mark_revisions.*',
            'transcripts.*', 'seat_plans.*',
            'reports.run', 'reports.export',
        ],

        'class_teacher' => [
            'students.view.class', 'students.view.section',
            'student_disciplines.view', 'student_disciplines.create',
            'student_attendance.view.class', 'student_attendance.create', 'student_attendance.update',
            'period_attendance.view', 'period_attendance.create', 'period_attendance.update',
            'routines.view.own',
            'marks.view.class', 'marks.view.subject', 'marks.create', 'marks.update',
            'lesson_plans.view', 'lesson_plans.create', 'lesson_plans.update',
            'notices.view', 'notices.create',
            'reports.run',
        ],

        'subject_teacher' => [
            'students.view.class', 'students.view.section',
            'period_attendance.view', 'period_attendance.create', 'period_attendance.update',
            'routines.view.own',
            'marks.view.subject', 'marks.create', 'marks.update',
            'lesson_plans.view', 'lesson_plans.create', 'lesson_plans.update',
            'syllabus.view',
            'courses.view', 'courses.update', 'lessons.*', 'live_classes.*',
            'quizzes.*', 'assignments.*',
            'leaves.view.own', 'leaves.create.own', 'staff_attendance.view.own',
            'payslips.view.own',
        ],

        'accountant' => [
            'fee_heads.*', 'fee_structures.*', 'fee_bills.*', 'fee_payments.*',
            'scholarships.*', 'waivers.*', 'reminders.*',
            'chart_of_accounts.*', 'vouchers.*', 'period_closures.*', 'budgets.*', 'tax_rates.*',
            'reports.run', 'reports.export',
        ],

        'cashier' => [
            'fee_bills.view', 'fee_bills.create',
            'fee_payments.view', 'fee_payments.create', 'fee_payments.refund',
            'reports.run',
        ],

        'hr_manager' => [
            'employees.*', 'contracts.*', 'qualifications.*',
            'leaves.*', 'leave_types.*',
            'payroll_components.*', 'salary_structures.*', 'payslips.*', 'advances.*', 'tax_certificates.*',
            'staff_attendance.*', 'biometric_imports.*',
            'reports.run', 'reports.export',
        ],

        'librarian' => [
            'books.*', 'book_copies.*', 'book_issues.*', 'holds.*', 'digital_books.*',
            'reports.run',
        ],

        'hostel_warden' => [
            'hostels.*', 'rooms.*', 'beds.*',
            'mess_menus.*', 'mess_attendance.*', 'visitor_logs.*',
            'reports.run',
        ],

        'transport_manager' => [
            'vehicles.*', 'drivers.*', 'transport_routes.*',
            'student_transports.*', 'fuel_logs.*', 'maintenance.*', 'gps.*',
            'reports.run',
        ],

        'inventory_manager' => [
            'items.*', 'vendors.*', 'grns.*', 'stock_issues.*', 'assets.*',
            'reports.run',
        ],

        'communication_officer' => [
            'comm_channels.*', 'templates.*', 'broadcasts.*', 'sms_quota.view',
            'notices.*', 'events.*',
        ],

        'frontdesk' => [
            'visitors.*', 'complaints.*', 'call_logs.*', 'postals.*', 'lost_items.*',
        ],

        'counselor' => [
            'medical_records.*', 'counseling.*', 'behavior.*',
        ],

        'parent' => [
            'students.view.own', 'leaves.view.own',
            'student_attendance.view.own',
            'fee_bills.view.own', 'fee_payments.view.own', 'fee_payments.create',
            'marks.view.own', 'transcripts.view',
            'routines.view.own',
            'notices.view', 'events.view', 'events.rsvp',
            'book_issues.view.own',
        ],

        'student' => [
            'students.view.own',
            'student_attendance.view.own',
            'fee_bills.view.own', 'fee_payments.view.own',
            'marks.view.own', 'transcripts.view',
            'routines.view.own',
            'lesson_plans.view',
            'courses.view', 'lessons.view', 'live_classes.view', 'quizzes.view',
            'assignments.view',
            'notices.view', 'events.view', 'events.rsvp',
            'book_issues.view.own',
        ],

        'alumni' => [
            'students.view.own', 'transcripts.view', 'notices.view', 'events.view',
        ],

        'guest' => [
            'notices.view', 'events.view',
        ],

    ],

];
