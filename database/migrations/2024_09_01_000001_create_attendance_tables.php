<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('student_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('section_id')->constrained();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained();
            $table->date('attendance_date');
            $table->enum('status', ['present', 'absent', 'late', 'half_day', 'leave', 'holiday'])->default('present');
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->string('source', 32)->default('manual')
                ->comment('manual|biometric|rfid|app|sms');
            $table->text('remark')->nullable();
            $table->foreignId('marked_by')->nullable()->constrained('users');
            $table->timestamp('locked_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'attendance_date'], 'sa_student_date_unique');
            $table->index(['tenant_id', 'attendance_date', 'status'], 'sa_date_status_idx');
            $table->index(['section_id', 'attendance_date']);
        });

        Schema::create('period_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->constrained();
            $table->foreignId('subject_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('teacher_user_id')->nullable()->constrained('users');
            $table->date('attendance_date');
            $table->integer('period_no');
            $table->enum('status', ['present', 'absent', 'late', 'leave']);
            $table->timestamps();
            $table->unique(['student_id', 'attendance_date', 'period_no'], 'pa_unique');
            $table->index(['tenant_id', 'attendance_date']);
        });

        Schema::create('staff_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->date('attendance_date');
            $table->enum('status', ['present', 'absent', 'late', 'half_day', 'leave', 'holiday', 'wfh']);
            $table->time('check_in')->nullable();
            $table->time('check_out')->nullable();
            $table->integer('late_minutes')->default(0);
            $table->integer('early_leave_minutes')->default(0);
            $table->decimal('overtime_hours', 5, 2)->default(0);
            $table->string('source', 32)->default('manual');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'attendance_date'], 'sta_emp_date_unique');
            $table->index(['tenant_id', 'attendance_date']);
        });

        Schema::create('attendance_locks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained();
            $table->date('lock_date');
            $table->string('scope', 32)->default('student')->comment('student|staff|both');
            $table->foreignId('locked_by')->constrained('users');
            $table->text('reason')->nullable();
            $table->timestamps();
            $table->unique(['section_id', 'lock_date', 'scope'], 'al_unique');
        });

        Schema::create('biometric_imports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->string('source', 64)->comment('zkteco|hikvision|csv|api');
            $table->string('file_path')->nullable();
            $table->integer('total_rows')->default(0);
            $table->integer('processed_rows')->default(0);
            $table->integer('matched')->default(0);
            $table->integer('unmatched')->default(0);
            $table->string('status', 32)->default('queued');
            $table->json('errors')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('biometric_imports');
        Schema::dropIfExists('attendance_locks');
        Schema::dropIfExists('staff_attendance');
        Schema::dropIfExists('period_attendance');
        Schema::dropIfExists('student_attendance');
    }
};
