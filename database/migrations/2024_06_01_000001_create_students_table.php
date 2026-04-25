<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();

            $table->string('admission_no', 40);
            $table->string('roll_no', 20)->nullable();
            $table->string('first_name', 80);
            $table->string('last_name', 80)->nullable();
            $table->string('name_bn', 160)->nullable();
            $table->date('dob');
            $table->enum('gender', ['male', 'female', 'other']);
            $table->string('blood_group', 5)->nullable();
            $table->string('religion', 40)->nullable();
            $table->string('nationality', 60)->default('Bangladeshi');
            $table->string('birth_cert_no', 50)->nullable();
            $table->string('nid', 20)->nullable();
            $table->string('photo_path')->nullable();

            $table->foreignId('current_class_id')->nullable()->constrained('classes');
            $table->foreignId('current_section_id')->nullable()->constrained('sections');
            $table->foreignId('academic_year_id')->nullable()->constrained();
            $table->date('admission_date');
            $table->string('previous_school')->nullable();
            $table->string('status', 32)->default('active')
                ->comment('active|transferred|passed_out|dropped|expelled|suspended');

            $table->string('father_name', 150)->nullable();
            $table->string('father_phone', 32)->nullable();
            $table->string('father_occupation', 80)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('mother_phone', 32)->nullable();
            $table->string('mother_occupation', 80)->nullable();
            $table->string('guardian_name', 150)->nullable();
            $table->string('guardian_phone', 32)->nullable();
            $table->string('guardian_relation', 32)->nullable();

            $table->text('present_address')->nullable();
            $table->text('permanent_address')->nullable();
            $table->string('city', 80)->nullable();
            $table->string('district', 80)->nullable();
            $table->string('postcode', 16)->nullable();

            $table->text('medical_summary_encrypted')->nullable();
            $table->text('special_needs')->nullable();
            $table->json('meta')->nullable();

            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'admission_no']);
            $table->index(['tenant_id', 'current_class_id', 'current_section_id'], 'students_class_section_idx');
            $table->index(['tenant_id', 'academic_year_id', 'status'], 'students_year_status_idx');
            $table->index(['tenant_id', 'guardian_phone'], 'students_guardian_phone_idx');
        });

        Schema::create('parents', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name', 150);
            $table->string('phone', 32)->nullable();
            $table->string('email', 190)->nullable();
            $table->string('occupation', 80)->nullable();
            $table->string('nid', 20)->nullable();
            $table->text('address')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'phone'], 'parents_phone_idx');
        });

        Schema::create('parent_student_links', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->constrained('parents')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained()->cascadeOnDelete();
            $table->enum('relation', ['father', 'mother', 'guardian', 'other'])->default('guardian');
            $table->boolean('is_primary')->default(false);
            $table->boolean('can_pickup')->default(true);
            $table->boolean('receive_notifications')->default(true);
            $table->timestamps();
            $table->unique(['parent_id', 'student_id']);
            $table->index(['tenant_id', 'student_id']);
        });

        Schema::create('student_transfers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('from_class_id')->nullable()->constrained('classes');
            $table->foreignId('from_section_id')->nullable()->constrained('sections');
            $table->foreignId('to_class_id')->nullable()->constrained('classes');
            $table->foreignId('to_section_id')->nullable()->constrained('sections');
            $table->foreignId('to_branch_id')->nullable()->constrained('branches');
            $table->date('effective_date');
            $table->string('reason', 255)->nullable();
            $table->string('status', 32)->default('pending')
                ->comment('pending|approved|rejected|completed');
            $table->foreignId('requested_by')->nullable()->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('student_promotions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('from_academic_year_id')->constrained('academic_years');
            $table->foreignId('to_academic_year_id')->constrained('academic_years');
            $table->foreignId('from_class_id')->constrained('classes');
            $table->foreignId('to_class_id')->constrained('classes');
            $table->foreignId('to_section_id')->nullable()->constrained('sections');
            $table->string('result', 32)->comment('promoted|repeated|withheld|dropped');
            $table->json('meta')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users');
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'from_academic_year_id', 'to_academic_year_id'], 'sp_year_unique');
        });

        Schema::create('student_disciplines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->date('incident_date');
            $table->string('category', 64)->nullable();
            $table->text('description');
            $table->string('action_taken', 255)->nullable();
            $table->string('severity', 16)->default('low');
            $table->foreignId('reported_by')->nullable()->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('alumni', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained();
            $table->string('name', 150);
            $table->string('email', 190)->nullable();
            $table->string('phone', 32)->nullable();
            $table->integer('graduation_year')->nullable();
            $table->string('current_occupation')->nullable();
            $table->string('current_institution')->nullable();
            $table->text('bio')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'graduation_year']);
        });

        // Now add deferred FK to users.linked_student_id
        Schema::table('users', function (Blueprint $table) {
            $table->foreign('linked_student_id')->references('id')->on('students')->nullOnDelete();
            $table->foreign('linked_parent_id')->references('id')->on('parents')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['linked_student_id']);
            $table->dropForeign(['linked_parent_id']);
        });
        Schema::dropIfExists('alumni');
        Schema::dropIfExists('student_disciplines');
        Schema::dropIfExists('student_promotions');
        Schema::dropIfExists('student_transfers');
        Schema::dropIfExists('parent_student_links');
        Schema::dropIfExists('parents');
        Schema::dropIfExists('students');
    }
};
