<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Tenant Routes
|--------------------------------------------------------------------------
|
| All routes registered here are scoped to a resolved tenant. Each module
| gates its routes with the `perm:` middleware so unauthorized users
| receive a 403 instead of a blank page. Concrete controllers will be
| added module-by-module in Phase 13; for now, every route renders a
| placeholder Blade view to confirm the route map is wired up.
|
*/

Route::view('/profile', 'tenant.profile.show')->name('profile.show');

// Org & academic structure.
Route::prefix('org')->name('org.')->group(function () {
    Route::view('/branches', 'tenant.org.branches')->middleware('perm:branches.view')->name('branches');
    Route::view('/academic-years', 'tenant.org.academic-years')->middleware('perm:academic_years.view')->name('academic-years');
    Route::view('/departments', 'tenant.org.departments')->middleware('perm:departments.view')->name('departments');
    Route::view('/holidays', 'tenant.org.holidays')->middleware('perm:holidays.view')->name('holidays');
});

Route::prefix('academic')->name('academic.')->group(function () {
    Route::view('/classes', 'tenant.academic.classes')->middleware('perm:classes.view')->name('classes');
    Route::view('/sections', 'tenant.academic.sections')->middleware('perm:sections.view')->name('sections');
    Route::view('/subjects', 'tenant.academic.subjects')->middleware('perm:subjects.view')->name('subjects');
    Route::view('/syllabus', 'tenant.academic.syllabus')->middleware('perm:syllabus.view')->name('syllabus');
});

// Students & parents.
Route::prefix('students')->name('students.')->group(function () {
    Route::view('/', 'tenant.students.index')
        ->middleware('perm:students.view|students.view.branch|students.view.class|students.view.section|students.view.own')
        ->name('index');
    Route::view('/parents', 'tenant.students.parents')->middleware('perm:parents.view')->name('parents');
    Route::view('/discipline', 'tenant.students.discipline')->middleware('perm:student_disciplines.view')->name('discipline');
});

// Admissions.
Route::prefix('admissions')->name('admissions.')->group(function () {
    Route::view('/applications', 'tenant.admissions.applications')->middleware('perm:applications.view')->name('applications');
    Route::view('/interviews', 'tenant.admissions.interviews')->middleware('perm:interviews.view')->name('interviews');
    Route::view('/enrollments', 'tenant.admissions.enrollments')->middleware('perm:enrollments.view')->name('enrollments');
});

// HR & payroll.
Route::prefix('hr')->name('hr.')->group(function () {
    Route::view('/employees', 'tenant.hr.employees')->middleware('perm:employees.view')->name('employees');
    Route::view('/leaves', 'tenant.hr.leaves')->middleware('perm:leaves.view|leaves.view.own')->name('leaves');
    Route::view('/contracts', 'tenant.hr.contracts')->middleware('perm:contracts.view')->name('contracts');
});

Route::prefix('payroll')->name('payroll.')->group(function () {
    Route::view('/components', 'tenant.payroll.components')->middleware('perm:payroll_components.view')->name('components');
    Route::view('/structures', 'tenant.payroll.structures')->middleware('perm:salary_structures.view')->name('structures');
    Route::view('/payslips', 'tenant.payroll.payslips')->middleware('perm:payslips.view|payslips.view.own')->name('payslips');
    Route::view('/advances', 'tenant.payroll.advances')->middleware('perm:advances.view')->name('advances');
});

// Attendance & timetable.
Route::prefix('attendance')->name('attendance.')->group(function () {
    Route::view('/students', 'tenant.attendance.students')->middleware('perm:student_attendance.view|student_attendance.view.class|student_attendance.view.own')->name('students');
    Route::view('/period', 'tenant.attendance.period')->middleware('perm:period_attendance.view')->name('period');
    Route::view('/staff', 'tenant.attendance.staff')->middleware('perm:staff_attendance.view|staff_attendance.view.own')->name('staff');
});

Route::prefix('timetable')->name('timetable.')->group(function () {
    Route::view('/routines', 'tenant.timetable.routines')->middleware('perm:routines.view|routines.view.own')->name('routines');
    Route::view('/substitutions', 'tenant.timetable.substitutions')->middleware('perm:substitutions.view')->name('substitutions');
});

// Exams.
Route::prefix('exams')->name('exams.')->group(function () {
    Route::view('/', 'tenant.exams.index')->middleware('perm:exams.view')->name('index');
    Route::view('/marks', 'tenant.exams.marks')->middleware('perm:marks.view|marks.view.class|marks.view.subject|marks.view.own')->name('marks');
    Route::view('/transcripts', 'tenant.exams.transcripts')->middleware('perm:transcripts.view')->name('transcripts');
    Route::view('/seat-plans', 'tenant.exams.seat-plans')->middleware('perm:seat_plans.view')->name('seat-plans');
});

// Fees.
Route::prefix('fees')->name('fees.')->group(function () {
    Route::view('/heads', 'tenant.fees.heads')->middleware('perm:fee_heads.view')->name('heads');
    Route::view('/structures', 'tenant.fees.structures')->middleware('perm:fee_structures.view')->name('structures');
    Route::view('/bills', 'tenant.fees.bills')->middleware('perm:fee_bills.view|fee_bills.view.own')->name('bills');
    Route::view('/payments', 'tenant.fees.payments')->middleware('perm:fee_payments.view|fee_payments.view.own')->name('payments');
    Route::view('/scholarships', 'tenant.fees.scholarships')->middleware('perm:scholarships.view')->name('scholarships');
});

// Accounts.
Route::prefix('accounts')->name('accounts.')->group(function () {
    Route::view('/coa', 'tenant.accounts.coa')->middleware('perm:chart_of_accounts.view')->name('coa');
    Route::view('/vouchers', 'tenant.accounts.vouchers')->middleware('perm:vouchers.view')->name('vouchers');
    Route::view('/budgets', 'tenant.accounts.budgets')->middleware('perm:budgets.view')->name('budgets');
});

// Support modules.
Route::prefix('library')->name('library.')->group(function () {
    Route::view('/books', 'tenant.library.books')->middleware('perm:books.view')->name('books');
    Route::view('/issues', 'tenant.library.issues')->middleware('perm:book_issues.view|book_issues.view.own')->name('issues');
    Route::view('/holds', 'tenant.library.holds')->middleware('perm:holds.view')->name('holds');
});

Route::prefix('hostel')->name('hostel.')->group(function () {
    Route::view('/buildings', 'tenant.hostel.buildings')->middleware('perm:hostels.view')->name('buildings');
    Route::view('/rooms', 'tenant.hostel.rooms')->middleware('perm:rooms.view')->name('rooms');
    Route::view('/mess', 'tenant.hostel.mess')->middleware('perm:mess_menus.view')->name('mess');
});

Route::prefix('transport')->name('transport.')->group(function () {
    Route::view('/vehicles', 'tenant.transport.vehicles')->middleware('perm:vehicles.view')->name('vehicles');
    Route::view('/routes', 'tenant.transport.routes')->middleware('perm:transport_routes.view')->name('routes');
    Route::view('/students', 'tenant.transport.students')->middleware('perm:student_transports.view')->name('students');
});

Route::prefix('inventory')->name('inventory.')->group(function () {
    Route::view('/items', 'tenant.inventory.items')->middleware('perm:items.view')->name('items');
    Route::view('/grns', 'tenant.inventory.grns')->middleware('perm:grns.view')->name('grns');
    Route::view('/assets', 'tenant.inventory.assets')->middleware('perm:assets.view')->name('assets');
});

Route::prefix('communication')->name('communication.')->group(function () {
    Route::view('/templates', 'tenant.communication.templates')->middleware('perm:templates.view')->name('templates');
    Route::view('/broadcasts', 'tenant.communication.broadcasts')->middleware('perm:broadcasts.view')->name('broadcasts');
});

Route::prefix('notices')->name('notices.')->group(function () {
    Route::view('/', 'tenant.notices.index')->middleware('perm:notices.view')->name('index');
    Route::view('/events', 'tenant.notices.events')->middleware('perm:events.view')->name('events');
});

Route::prefix('lms')->name('lms.')->group(function () {
    Route::view('/courses', 'tenant.lms.courses')->middleware('perm:courses.view')->name('courses');
    Route::view('/live', 'tenant.lms.live')->middleware('perm:live_classes.view')->name('live');
    Route::view('/quizzes', 'tenant.lms.quizzes')->middleware('perm:quizzes.view')->name('quizzes');
    Route::view('/assignments', 'tenant.lms.assignments')->middleware('perm:assignments.view')->name('assignments');
});

Route::prefix('frontdesk')->name('frontdesk.')->group(function () {
    Route::view('/visitors', 'tenant.frontdesk.visitors')->middleware('perm:visitors.view')->name('visitors');
    Route::view('/complaints', 'tenant.frontdesk.complaints')->middleware('perm:complaints.view')->name('complaints');
    Route::view('/postal', 'tenant.frontdesk.postal')->middleware('perm:postals.view')->name('postal');
});

Route::prefix('wellbeing')->name('wellbeing.')->group(function () {
    Route::view('/medical', 'tenant.wellbeing.medical')->middleware('perm:medical_records.view')->name('medical');
    Route::view('/counseling', 'tenant.wellbeing.counseling')->middleware('perm:counseling.view')->name('counseling');
    Route::view('/behavior', 'tenant.wellbeing.behavior')->middleware('perm:behavior.view')->name('behavior');
});

Route::prefix('documents')->name('documents.')->group(function () {
    Route::view('/folders', 'tenant.documents.folders')->middleware('perm:doc_folders.view')->name('folders');
    Route::view('/files', 'tenant.documents.files')->middleware('perm:doc_files.view')->name('files');
});

Route::prefix('reports')->name('reports.')->group(function () {
    Route::view('/', 'tenant.reports.index')->middleware('perm:reports.view')->name('index');
});

Route::prefix('settings')->name('settings.')->group(function () {
    Route::view('/', 'tenant.settings.index')->middleware('perm:settings.view')->name('index');
    Route::view('/brand', 'tenant.settings.brand')->middleware('perm:brand.view')->name('brand');
    Route::view('/users', 'tenant.settings.users')->middleware('perm:users.view')->name('users');
    Route::view('/roles', 'tenant.settings.roles')->middleware('perm:roles.view')->name('roles');
});
