<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->string('code', 32);
            $table->string('name', 64);
            $table->string('name_bn', 96)->nullable();
            $table->integer('level')->default(0)->comment('e.g. 1=Class 1, 6=Class 6, 11=HSC-1');
            $table->integer('capacity')->default(50);
            $table->string('stream', 32)->nullable()->comment('science|arts|commerce|null');
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'branch_id', 'code']);
            $table->index(['tenant_id', 'level']);
        });

        Schema::create('sections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained();
            $table->string('code', 16);
            $table->string('name', 32);
            $table->integer('capacity')->default(40);
            $table->foreignId('class_teacher_user_id')->nullable()->constrained('users');
            $table->string('shift', 16)->nullable()->comment('morning|day|evening');
            $table->string('room_no', 16)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['class_id', 'academic_year_id', 'code']);
        });

        Schema::create('subject_groups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subject_group_id')->nullable()->constrained();
            $table->foreignId('department_id')->nullable()->constrained();
            $table->string('code', 32);
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('type', 32)->default('theory')
                ->comment('theory|practical|both|optional|additional|cocurricular');
            $table->boolean('is_language')->default(false);
            $table->integer('default_total_marks')->default(100);
            $table->integer('default_pass_marks')->default(33);
            $table->json('meta')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('class_subjects', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('class_id')->constrained('classes')->cascadeOnDelete();
            $table->foreignId('subject_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_year_id')->constrained();
            $table->boolean('is_compulsory')->default(true);
            $table->integer('total_marks')->nullable();
            $table->integer('pass_marks')->nullable();
            $table->integer('credit_hours')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['class_id', 'subject_id', 'academic_year_id'], 'class_subj_year_unique');
        });

        Schema::create('student_subject_choices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('student_id');
            $table->foreignId('subject_id')->constrained();
            $table->foreignId('academic_year_id')->constrained();
            $table->string('status', 32)->default('selected')
                ->comment('selected|approved|rejected|withdrawn');
            $table->timestamps();
            $table->unique(['student_id', 'subject_id', 'academic_year_id'], 'ssc_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('student_subject_choices');
        Schema::dropIfExists('class_subjects');
        Schema::dropIfExists('subjects');
        Schema::dropIfExists('subject_groups');
        Schema::dropIfExists('sections');
        Schema::dropIfExists('classes');
    }
};
