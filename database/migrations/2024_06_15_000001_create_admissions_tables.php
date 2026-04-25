<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('academic_year_id')->constrained();
            $table->foreignId('class_id')->constrained('classes');
            $table->string('application_no', 40);
            $table->string('first_name', 80);
            $table->string('last_name', 80)->nullable();
            $table->string('name_bn', 160)->nullable();
            $table->date('dob');
            $table->enum('gender', ['male', 'female', 'other']);
            $table->string('religion', 40)->nullable();
            $table->string('birth_cert_no', 50)->nullable();
            $table->string('father_name', 150)->nullable();
            $table->string('father_phone', 32)->nullable();
            $table->string('father_occupation', 80)->nullable();
            $table->string('mother_name', 150)->nullable();
            $table->string('mother_phone', 32)->nullable();
            $table->string('guardian_phone', 32)->nullable();
            $table->text('present_address')->nullable();
            $table->text('permanent_address')->nullable();
            $table->string('previous_school')->nullable();
            $table->string('previous_class')->nullable();
            $table->string('photo_path')->nullable();
            $table->string('status', 32)->default('submitted')
                ->comment('draft|submitted|fee_paid|under_review|shortlisted|interview_scheduled|interviewed|accepted|enrolled|rejected|withdrawn');
            $table->decimal('form_fee', 10, 2)->default(0);
            $table->boolean('form_fee_paid')->default(false);
            $table->string('payment_reference', 64)->nullable();
            $table->json('answers')->nullable();
            $table->json('meta')->nullable();
            $table->ipAddress('source_ip')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['tenant_id', 'application_no']);
            $table->index(['tenant_id', 'status']);
            $table->index(['tenant_id', 'guardian_phone'], 'app_guardian_phone_idx');
        });

        Schema::create('application_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->string('category', 64);
            $table->string('file_path');
            $table->string('mime', 64)->nullable();
            $table->boolean('verified')->default(false);
            $table->timestamps();
        });

        Schema::create('application_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 12, 2);
            $table->string('method', 32);
            $table->string('gateway', 32)->nullable();
            $table->string('gateway_txn_id')->nullable();
            $table->string('status', 16)->default('pending');
            $table->json('gateway_response')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
        });

        Schema::create('application_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->boolean('is_internal')->default(false);
            $table->text('body');
            $table->timestamps();
        });

        Schema::create('screening_results', function (Blueprint $table) {
            $table->id();
            $table->foreignId('application_id')->constrained()->cascadeOnDelete();
            $table->decimal('score', 6, 2)->nullable();
            $table->text('notes')->nullable();
            $table->string('decision', 16)->nullable()->comment('shortlist|reject|hold');
            $table->foreignId('decided_by')->nullable()->constrained('users');
            $table->timestamp('decided_at')->nullable();
            $table->timestamps();
        });

        Schema::create('interviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->constrained();
            $table->dateTime('scheduled_at');
            $table->string('location', 120)->nullable();
            $table->string('mode', 16)->default('in_person')
                ->comment('in_person|online');
            $table->string('online_link')->nullable();
            $table->string('status', 16)->default('scheduled')
                ->comment('scheduled|completed|no_show|rescheduled|cancelled');
            $table->decimal('average_score', 6, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamps();
        });

        Schema::create('interview_panels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained();
            $table->boolean('is_chair')->default(false);
            $table->boolean('conflict_of_interest')->default(false);
            $table->timestamps();
        });

        Schema::create('interview_scores', function (Blueprint $table) {
            $table->id();
            $table->foreignId('interview_id')->constrained()->cascadeOnDelete();
            $table->foreignId('panel_user_id')->constrained('users');
            $table->string('rubric_key', 64);
            $table->decimal('score', 6, 2);
            $table->text('comment')->nullable();
            $table->timestamps();
        });

        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('application_id')->nullable()->constrained();
            $table->foreignId('student_id')->nullable()->constrained();
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('section_id')->constrained();
            $table->foreignId('academic_year_id')->constrained();
            $table->date('enrolled_on');
            $table->string('roll_no', 20)->nullable();
            $table->string('status', 16)->default('active');
            $table->foreignId('enrolled_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('id_card_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->string('code', 32);
            $table->string('name');
            $table->string('layout', 32)->default('standard');
            $table->json('settings')->nullable();
            $table->boolean('is_default')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('id_cards', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            // Polymorphic: students or employees
            $table->morphs('subject');
            $table->foreignId('id_card_template_id')->constrained();
            $table->string('rfid_uid', 64)->nullable()->index();
            $table->date('issued_on');
            $table->date('expires_on')->nullable();
            $table->string('status', 16)->default('active');
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        Schema::create('rfid_mappings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('rfid_uid', 64)->unique();
            $table->morphs('subject');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rfid_mappings');
        Schema::dropIfExists('id_cards');
        Schema::dropIfExists('id_card_templates');
        Schema::dropIfExists('enrollments');
        Schema::dropIfExists('interview_scores');
        Schema::dropIfExists('interview_panels');
        Schema::dropIfExists('interviews');
        Schema::dropIfExists('screening_results');
        Schema::dropIfExists('application_messages');
        Schema::dropIfExists('application_payments');
        Schema::dropIfExists('application_documents');
        Schema::dropIfExists('applications');
    }
};
