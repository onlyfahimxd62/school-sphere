<?php

declare(strict_types=1);

/**
 * Centralized permission registry. Used by PermissionSeeder to populate
 * the `permissions` table, by middleware to validate references, and by
 * the role builder to compose role-permission matrices.
 *
 * Naming convention: <domain>.<resource>.<action>[.<scope>]
 *   action ∈ {view, create, update, delete, approve, export, import, assign, restore}
 *   scope  ∈ {own, branch, class, section, subject}
 *
 * The list is grouped by domain to keep the file scannable.
 */

return [

    'tenancy' => [
        'tenants.view', 'tenants.create', 'tenants.update', 'tenants.suspend',
        'tenants.terminate', 'tenants.impersonate', 'tenants.activate',
        'plans.view', 'plans.create', 'plans.update', 'plans.delete',
        'subscriptions.view', 'subscriptions.update', 'subscriptions.cancel',
        'subscriptions.refund', 'saas_invoices.view', 'saas_invoices.create',
        'saas_invoices.send', 'saas_invoices.void',
        'saas_payments.view', 'saas_payments.refund',
        'saas_support.view', 'saas_support.respond', 'saas_support.close',
        'saas_leads.view', 'saas_leads.create', 'saas_leads.update', 'saas_leads.assign',
    ],

    'identity' => [
        'users.view', 'users.create', 'users.update', 'users.delete',
        'users.impersonate', 'users.unlock', 'users.reset_password',
        'roles.view', 'roles.create', 'roles.update', 'roles.delete',
        'roles.assign', 'permissions.view',
        'sessions.view', 'sessions.revoke', 'devices.view', 'devices.revoke',
        '2fa.view', '2fa.reset', 'login_attempts.view',
        'role_delegations.create', 'role_delegations.revoke', 'role_delegations.view',
    ],

    'org' => [
        'branches.view', 'branches.create', 'branches.update', 'branches.delete',
        'academic_years.view', 'academic_years.create', 'academic_years.update', 'academic_years.activate',
        'terms.view', 'terms.create', 'terms.update',
        'departments.view', 'departments.create', 'departments.update', 'departments.delete',
        'holidays.view', 'holidays.create', 'holidays.update', 'holidays.delete',
    ],

    'academic' => [
        'classes.view', 'classes.create', 'classes.update', 'classes.delete',
        'sections.view', 'sections.create', 'sections.update', 'sections.delete',
        'subjects.view', 'subjects.create', 'subjects.update', 'subjects.delete',
        'class_subjects.view', 'class_subjects.update',
        'syllabus.view', 'syllabus.create', 'syllabus.update', 'syllabus.publish',
        'lesson_plans.view', 'lesson_plans.create', 'lesson_plans.update', 'lesson_plans.approve',
    ],

    'students' => [
        'students.view', 'students.view.own', 'students.view.branch', 'students.view.class', 'students.view.section',
        'students.create', 'students.update', 'students.delete', 'students.restore',
        'students.export', 'students.import', 'students.transfer', 'students.promote',
        'students.archive', 'students.alumni',
        'parents.view', 'parents.create', 'parents.update', 'parents.delete',
        'student_disciplines.view', 'student_disciplines.create', 'student_disciplines.update',
        'id_cards.view', 'id_cards.print',
    ],

    'admissions' => [
        'applications.view', 'applications.create', 'applications.update',
        'applications.screen', 'applications.shortlist', 'applications.reject',
        'applications.approve', 'applications.export',
        'interviews.view', 'interviews.create', 'interviews.update', 'interviews.score',
        'enrollments.view', 'enrollments.create', 'enrollments.update',
    ],

    'hr' => [
        'employees.view', 'employees.create', 'employees.update', 'employees.delete',
        'employees.export', 'employees.import',
        'contracts.view', 'contracts.create', 'contracts.update',
        'qualifications.view', 'qualifications.create', 'qualifications.update',
        'leaves.view', 'leaves.view.own', 'leaves.create', 'leaves.create.own',
        'leaves.approve', 'leaves.cancel',
        'leave_types.view', 'leave_types.create', 'leave_types.update',
    ],

    'payroll' => [
        'payroll_components.view', 'payroll_components.create', 'payroll_components.update',
        'salary_structures.view', 'salary_structures.create', 'salary_structures.update',
        'payslips.view', 'payslips.view.own', 'payslips.generate', 'payslips.approve',
        'payslips.disburse', 'payslips.export',
        'advances.view', 'advances.create', 'advances.approve',
        'tax_certificates.view', 'tax_certificates.generate',
    ],

    'attendance' => [
        'student_attendance.view', 'student_attendance.view.own', 'student_attendance.view.class',
        'student_attendance.create', 'student_attendance.update', 'student_attendance.export',
        'period_attendance.view', 'period_attendance.create', 'period_attendance.update',
        'staff_attendance.view', 'staff_attendance.view.own', 'staff_attendance.create', 'staff_attendance.update',
        'biometric_imports.view', 'biometric_imports.create',
        'attendance_locks.create', 'attendance_locks.delete',
    ],

    'timetable' => [
        'time_slots.view', 'time_slots.create', 'time_slots.update',
        'routines.view', 'routines.view.own', 'routines.create', 'routines.update', 'routines.publish',
        'substitutions.view', 'substitutions.create', 'substitutions.approve',
    ],

    'exams' => [
        'grading_schemes.view', 'grading_schemes.create', 'grading_schemes.update',
        'exams.view', 'exams.create', 'exams.update', 'exams.delete', 'exams.publish',
        'exam_subjects.view', 'exam_subjects.update',
        'marks.view', 'marks.view.own', 'marks.view.class', 'marks.view.subject',
        'marks.create', 'marks.update', 'marks.approve', 'marks.export',
        'mark_revisions.view', 'mark_revisions.approve',
        'transcripts.view', 'transcripts.generate',
        'seat_plans.view', 'seat_plans.create', 'seat_plans.update', 'seat_plans.publish',
    ],

    'fees' => [
        'fee_heads.view', 'fee_heads.create', 'fee_heads.update', 'fee_heads.delete',
        'fee_structures.view', 'fee_structures.create', 'fee_structures.update', 'fee_structures.publish',
        'fee_bills.view', 'fee_bills.view.own', 'fee_bills.create', 'fee_bills.update',
        'fee_bills.cancel', 'fee_bills.export',
        'fee_payments.view', 'fee_payments.view.own', 'fee_payments.create', 'fee_payments.refund',
        'fee_payments.export', 'fee_payments.reconcile',
        'scholarships.view', 'scholarships.create', 'scholarships.update', 'scholarships.approve',
        'waivers.view', 'waivers.create', 'waivers.approve',
        'reminders.view', 'reminders.create', 'reminders.send',
    ],

    'accounts' => [
        'chart_of_accounts.view', 'chart_of_accounts.create', 'chart_of_accounts.update',
        'vouchers.view', 'vouchers.create', 'vouchers.update', 'vouchers.approve', 'vouchers.post',
        'period_closures.view', 'period_closures.create', 'period_closures.reverse',
        'budgets.view', 'budgets.create', 'budgets.update', 'budgets.approve',
        'tax_rates.view', 'tax_rates.create', 'tax_rates.update',
    ],

    'library' => [
        'books.view', 'books.create', 'books.update', 'books.delete',
        'book_copies.view', 'book_copies.create', 'book_copies.update',
        'book_issues.view', 'book_issues.view.own', 'book_issues.create', 'book_issues.return', 'book_issues.fine',
        'holds.view', 'holds.create', 'holds.fulfill',
        'digital_books.view', 'digital_books.create', 'digital_books.update',
    ],

    'hostel' => [
        'hostels.view', 'hostels.create', 'hostels.update',
        'rooms.view', 'rooms.create', 'rooms.update',
        'beds.view', 'beds.allocate', 'beds.release',
        'mess_menus.view', 'mess_menus.create', 'mess_menus.update',
        'mess_attendance.view', 'mess_attendance.create',
        'visitor_logs.view', 'visitor_logs.create',
    ],

    'transport' => [
        'vehicles.view', 'vehicles.create', 'vehicles.update',
        'drivers.view', 'drivers.create', 'drivers.update',
        'transport_routes.view', 'transport_routes.create', 'transport_routes.update',
        'student_transports.view', 'student_transports.create', 'student_transports.update',
        'fuel_logs.view', 'fuel_logs.create',
        'maintenance.view', 'maintenance.create', 'maintenance.approve',
        'gps.view',
    ],

    'inventory' => [
        'items.view', 'items.create', 'items.update', 'items.delete',
        'vendors.view', 'vendors.create', 'vendors.update',
        'grns.view', 'grns.create', 'grns.approve',
        'stock_issues.view', 'stock_issues.create', 'stock_issues.return',
        'assets.view', 'assets.create', 'assets.update', 'assets.transfer', 'assets.dispose',
    ],

    'communication' => [
        'comm_channels.view', 'comm_channels.update',
        'templates.view', 'templates.create', 'templates.update',
        'broadcasts.view', 'broadcasts.create', 'broadcasts.send',
        'sms_quota.view', 'sms_quota.topup',
    ],

    'notice' => [
        'notices.view', 'notices.create', 'notices.update', 'notices.delete', 'notices.publish',
        'events.view', 'events.create', 'events.update', 'events.delete', 'events.rsvp',
        'galleries.view', 'galleries.create', 'galleries.update',
    ],

    'lms' => [
        'courses.view', 'courses.create', 'courses.update', 'courses.publish',
        'lessons.view', 'lessons.create', 'lessons.update',
        'live_classes.view', 'live_classes.create', 'live_classes.update', 'live_classes.start',
        'quizzes.view', 'quizzes.create', 'quizzes.update', 'quizzes.publish',
        'assignments.view', 'assignments.create', 'assignments.update', 'assignments.grade',
    ],

    'frontdesk' => [
        'visitors.view', 'visitors.create', 'visitors.update',
        'complaints.view', 'complaints.create', 'complaints.update', 'complaints.resolve',
        'call_logs.view', 'call_logs.create',
        'postals.view', 'postals.create', 'postals.update',
        'lost_items.view', 'lost_items.create', 'lost_items.update', 'lost_items.return',
    ],

    'wellbeing' => [
        'medical_records.view', 'medical_records.create', 'medical_records.update',
        'counseling.view', 'counseling.create', 'counseling.update',
        'behavior.view', 'behavior.create', 'behavior.update',
    ],

    'documents' => [
        'doc_folders.view', 'doc_folders.create', 'doc_folders.update', 'doc_folders.delete',
        'doc_files.view', 'doc_files.upload', 'doc_files.update', 'doc_files.delete',
    ],

    'reports' => [
        'reports.view', 'reports.run', 'reports.export', 'reports.schedule', 'reports.share',
    ],

    'settings' => [
        'settings.view', 'settings.update', 'brand.view', 'brand.update',
        'notification_prefs.update', 'app_versions.view', 'app_versions.update',
        'export_requests.view', 'export_requests.fulfill',
        'deletion_requests.view', 'deletion_requests.fulfill',
        'legal_holds.view', 'legal_holds.create', 'legal_holds.release',
    ],

];
