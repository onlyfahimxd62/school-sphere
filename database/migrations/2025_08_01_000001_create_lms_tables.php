<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('courses', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->nullable()->constrained('classes');
            $table->foreignId('subject_id')->nullable()->constrained();
            $table->foreignId('academic_year_id')->nullable()->constrained();
            $table->foreignId('teacher_user_id')->nullable()->constrained('users');
            $table->string('code', 64);
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('cover_path')->nullable();
            $table->boolean('is_published')->default(false);
            $table->boolean('drip_enabled')->default(false);
            $table->boolean('certificate_enabled')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('course_lessons', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_lesson_id')->nullable()->constrained('course_lessons')->nullOnDelete();
            $table->string('title');
            $table->text('content')->nullable();
            $table->string('video_url')->nullable();
            $table->integer('duration_minutes')->nullable();
            $table->integer('sort_order')->default(0);
            $table->date('available_from')->nullable();
            $table->boolean('is_published')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('course_resources', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_lesson_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('file_path')->nullable();
            $table->string('external_url')->nullable();
            $table->string('type', 16)->default('file');
            $table->timestamps();
        });

        Schema::create('course_progress', function (Blueprint $table) {
            $table->id();
            $table->foreignId('course_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_lesson_id')->constrained()->cascadeOnDelete();
            $table->boolean('completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->integer('seconds_watched')->default(0);
            $table->timestamps();
            $table->unique(['student_id', 'course_lesson_id'], 'cp_unique');
        });

        Schema::create('live_classes', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained();
            $table->foreignId('subject_id')->nullable()->constrained();
            $table->foreignId('teacher_user_id')->constrained('users');
            $table->string('platform', 16)->default('jitsi')->comment('jitsi|zoom|meet|custom');
            $table->string('meeting_id')->nullable();
            $table->string('join_url');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('recording_url')->nullable();
            $table->string('status', 16)->default('scheduled');
            $table->timestamps();
            $table->index(['tenant_id', 'starts_at']);
        });

        Schema::create('live_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('live_class_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->dateTime('joined_at')->nullable();
            $table->dateTime('left_at')->nullable();
            $table->integer('total_minutes')->default(0);
            $table->timestamps();
            $table->unique(['live_class_id', 'student_id']);
        });

        Schema::create('quizzes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('course_id')->nullable()->constrained();
            $table->foreignId('section_id')->nullable()->constrained();
            $table->foreignId('subject_id')->nullable()->constrained();
            $table->string('title');
            $table->text('instructions')->nullable();
            $table->integer('time_limit_minutes')->nullable();
            $table->integer('total_marks')->default(0);
            $table->boolean('shuffle_questions')->default(false);
            $table->boolean('shuffle_options')->default(false);
            $table->dateTime('opens_at')->nullable();
            $table->dateTime('closes_at')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });

        Schema::create('questions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->nullable()->constrained();
            $table->foreignId('subject_id')->nullable()->constrained();
            $table->string('type', 16)->default('mcq')
                ->comment('mcq|multi|true_false|short|long|fill|matching');
            $table->text('body');
            $table->integer('marks')->default(1);
            $table->integer('sort_order')->default(0);
            $table->boolean('is_in_bank')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('question_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('question_id')->constrained()->cascadeOnDelete();
            $table->text('body');
            $table->boolean('is_correct')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('attempts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('quiz_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->dateTime('started_at');
            $table->dateTime('submitted_at')->nullable();
            $table->integer('total_marks')->default(0);
            $table->integer('score')->default(0);
            $table->string('status', 16)->default('in_progress');
            $table->timestamps();
        });

        Schema::create('attempt_answers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('attempt_id')->constrained()->cascadeOnDelete();
            $table->foreignId('question_id')->constrained();
            $table->json('selected_option_ids')->nullable();
            $table->text('answer_text')->nullable();
            $table->boolean('is_correct')->nullable();
            $table->decimal('awarded_marks', 6, 2)->default(0);
            $table->text('grader_feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('section_id')->nullable()->constrained();
            $table->foreignId('subject_id')->constrained();
            $table->foreignId('teacher_user_id')->constrained('users');
            $table->string('title');
            $table->text('description')->nullable();
            $table->dateTime('assigned_at');
            $table->dateTime('due_at');
            $table->integer('total_marks')->default(100);
            $table->boolean('allow_late')->default(true);
            $table->decimal('late_penalty_per_day', 5, 2)->default(0);
            $table->boolean('group_submission')->default(false);
            $table->json('attachments')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
            $table->index(['tenant_id', 'class_id', 'subject_id']);
        });

        Schema::create('assignment_submissions', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('assignment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->dateTime('submitted_at');
            $table->boolean('is_late')->default(false);
            $table->json('files')->nullable();
            $table->text('text_content')->nullable();
            $table->string('status', 16)->default('submitted');
            $table->decimal('similarity_score', 5, 2)->nullable();
            $table->timestamps();
            $table->unique(['assignment_id', 'student_id']);
        });

        Schema::create('assignment_grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('assignment_submission_id')->constrained()->cascadeOnDelete();
            $table->decimal('marks', 6, 2);
            $table->text('feedback')->nullable();
            $table->foreignId('graded_by')->nullable()->constrained('users');
            $table->timestamp('graded_at')->nullable();
            $table->timestamps();
        });

        Schema::create('rubrics', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->json('criteria');
            $table->timestamps();
        });

        Schema::create('rubric_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('rubric_id')->constrained();
            $table->morphs('subject');
            $table->json('scores');
            $table->decimal('total', 6, 2);
            $table->foreignId('graded_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rubric_scores');
        Schema::dropIfExists('rubrics');
        Schema::dropIfExists('assignment_grades');
        Schema::dropIfExists('assignment_submissions');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('attempt_answers');
        Schema::dropIfExists('attempts');
        Schema::dropIfExists('question_options');
        Schema::dropIfExists('questions');
        Schema::dropIfExists('quizzes');
        Schema::dropIfExists('live_attendance');
        Schema::dropIfExists('live_classes');
        Schema::dropIfExists('course_progress');
        Schema::dropIfExists('course_resources');
        Schema::dropIfExists('course_lessons');
        Schema::dropIfExists('courses');
    }
};
