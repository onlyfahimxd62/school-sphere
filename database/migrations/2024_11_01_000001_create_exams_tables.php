<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_schemes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->boolean('is_default')->default(false);
            $table->boolean('is_gpa')->default(true);
            $table->decimal('max_gpa', 4, 2)->default(5);
            $table->boolean('treat_absent_as_zero')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('grading_bands', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('grading_scheme_id')->constrained()->cascadeOnDelete();
            $table->string('grade', 4);
            $table->decimal('min_pct', 5, 2);
            $table->decimal('max_pct', 5, 2);
            $table->decimal('grade_point', 4, 2)->default(0);
            $table->string('remark', 64)->nullable();
            $table->boolean('is_pass')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['grading_scheme_id', 'min_pct']);
        });

        Schema::create('subject_grading_overrides', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained();
            $table->foreignId('grading_scheme_id')->constrained();
            $table->foreignId('class_id')->nullable()->constrained('classes');
            $table->timestamps();
        });

        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('academic_year_id')->constrained();
            $table->foreignId('term_id')->nullable()->constrained();
            $table->string('code', 64);
            $table->string('name');
            $table->string('type', 32)->comment('class_test|mid|final|improvement|admit|prelim');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->decimal('weight_in_final', 5, 2)->default(1);
            $table->foreignId('grading_scheme_id')->nullable()->constrained();
            $table->string('status', 32)->default('planned')
                ->comment('planned|active|completed|cancelled|published');
            $table->timestamp('marks_lock_at')->nullable();
            $table->timestamp('result_publish_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('exam_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes');
            $table->timestamps();
            $table->unique(['exam_id', 'class_id']);
        });

        Schema::create('exam_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('subject_id')->constrained();
            $table->date('exam_date')->nullable();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->string('room_no', 32)->nullable();
            $table->integer('total_marks')->default(100);
            $table->integer('pass_marks')->default(33);
            $table->boolean('has_practical')->default(false);
            $table->integer('practical_marks')->default(0);
            $table->boolean('has_internal')->default(false);
            $table->integer('internal_marks')->default(0);
            $table->timestamps();
            $table->unique(['exam_id', 'class_id', 'subject_id'], 'es_unique');
        });

        Schema::create('seat_plans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained();
            $table->string('room_no', 32);
            $table->integer('rows_count');
            $table->integer('cols_count');
            $table->integer('capacity');
            $table->json('layout')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('seat_plan_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('seat_plan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('exam_subject_id')->nullable()->constrained();
            $table->integer('row_no');
            $table->integer('col_no');
            $table->string('seat_label', 16);
            $table->timestamps();
            $table->unique(['seat_plan_id', 'row_no', 'col_no'], 'spe_pos_unique');
        });

        Schema::create('invigilator_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained();
            $table->foreignId('exam_subject_id')->nullable()->constrained();
            $table->foreignId('seat_plan_id')->nullable()->constrained();
            $table->foreignId('employee_id')->constrained();
            $table->string('role', 32)->default('invigilator')->comment('invigilator|chief|relief');
            $table->timestamps();
        });

        Schema::create('marks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained();
            $table->foreignId('exam_subject_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->decimal('theory', 6, 2)->nullable();
            $table->decimal('practical', 6, 2)->nullable();
            $table->decimal('internal', 6, 2)->nullable();
            $table->decimal('total', 7, 2)->nullable();
            $table->decimal('percentage', 5, 2)->nullable();
            $table->string('grade', 4)->nullable();
            $table->decimal('grade_point', 4, 2)->nullable();
            $table->boolean('is_absent')->default(false);
            $table->boolean('is_failed')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->foreignId('entered_by')->nullable()->constrained('users');
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->foreignId('moderated_by')->nullable()->constrained('users');
            $table->timestamp('entered_at')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamp('moderated_at')->nullable();
            $table->text('remark')->nullable();
            $table->timestamps();
            $table->unique(['exam_id', 'exam_subject_id', 'student_id'], 'marks_unique');
            $table->index(['tenant_id', 'exam_id']);
        });

        Schema::create('marks_revisions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('marks_id')->constrained('marks')->cascadeOnDelete();
            $table->foreignId('tenant_id')->constrained();
            $table->json('before_state');
            $table->json('after_state');
            $table->string('reason', 255)->nullable();
            $table->foreignId('changed_by')->constrained('users');
            $table->timestamp('changed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('result_publications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained();
            $table->foreignId('class_id')->nullable()->constrained('classes');
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->constrained('users');
            $table->boolean('parents_notified')->default(false);
            $table->timestamps();
        });

        Schema::create('result_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('exam_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->string('reason', 64)->comment('fee_due|disciplinary|incomplete|review');
            $table->text('description')->nullable();
            $table->boolean('is_released')->default(false);
            $table->foreignId('held_by')->constrained('users');
            $table->foreignId('released_by')->nullable()->constrained('users');
            $table->timestamp('held_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamps();
        });

        Schema::create('marksheet_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('layout', 64)->default('standard');
            $table->json('settings')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('transcripts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->string('verification_token', 64)->unique();
            $table->json('snapshot')->nullable();
            $table->string('file_path')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transcripts');
        Schema::dropIfExists('marksheet_templates');
        Schema::dropIfExists('result_holds');
        Schema::dropIfExists('result_publications');
        Schema::dropIfExists('marks_revisions');
        Schema::dropIfExists('marks');
        Schema::dropIfExists('invigilator_assignments');
        Schema::dropIfExists('seat_plan_entries');
        Schema::dropIfExists('seat_plans');
        Schema::dropIfExists('exam_subjects');
        Schema::dropIfExists('exam_classes');
        Schema::dropIfExists('exams');
        Schema::dropIfExists('subject_grading_overrides');
        Schema::dropIfExists('grading_bands');
        Schema::dropIfExists('grading_schemes');
    }
};
