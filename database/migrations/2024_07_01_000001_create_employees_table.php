<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('department_id')->nullable()->constrained();

            $table->string('employee_no', 40);
            $table->string('first_name', 80);
            $table->string('last_name', 80)->nullable();
            $table->string('name_bn', 160)->nullable();
            $table->date('dob')->nullable();
            $table->enum('gender', ['male', 'female', 'other'])->nullable();
            $table->string('blood_group', 5)->nullable();
            $table->string('religion', 40)->nullable();
            $table->string('nid', 20)->nullable();
            $table->string('photo_path')->nullable();
            $table->string('designation', 120)->nullable();
            $table->string('employment_type', 32)->default('permanent')
                ->comment('permanent|contract|part_time|visiting|trainee');
            $table->date('joining_date');
            $table->date('confirmation_date')->nullable();
            $table->date('separation_date')->nullable();
            $table->string('separation_reason', 255)->nullable();
            $table->string('status', 32)->default('active')
                ->comment('active|on_leave|terminated|resigned|retired|deceased');

            $table->string('phone', 32)->nullable();
            $table->string('alt_phone', 32)->nullable();
            $table->string('email', 190)->nullable();
            $table->text('present_address')->nullable();
            $table->text('permanent_address')->nullable();

            $table->string('emergency_contact_name', 150)->nullable();
            $table->string('emergency_contact_phone', 32)->nullable();
            $table->string('emergency_contact_relation', 32)->nullable();

            $table->string('bank_name', 80)->nullable();
            $table->string('bank_branch', 80)->nullable();
            $table->string('bank_account', 32)->nullable();
            $table->string('bank_routing', 32)->nullable();
            $table->string('mfs_provider', 32)->nullable()->comment('bkash|nagad|rocket');
            $table->string('mfs_number', 32)->nullable();

            $table->text('medical_summary_encrypted')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();
            $table->unique(['tenant_id', 'employee_no']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('employee_contracts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('contract_no', 40);
            $table->string('type', 32);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->decimal('basic_salary', 12, 2);
            $table->boolean('is_current')->default(true);
            $table->string('document_path')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['employee_id', 'is_current']);
        });

        Schema::create('employee_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('category', 64);
            $table->string('title');
            $table->string('document_no', 64)->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->string('file_path');
            $table->boolean('verified')->default(false);
            $table->foreignId('verified_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('employee_qualifications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->string('degree', 80);
            $table->string('institution');
            $table->string('board', 80)->nullable();
            $table->integer('passing_year')->nullable();
            $table->string('grade', 16)->nullable();
            $table->decimal('cgpa', 4, 2)->nullable();
            $table->string('subject', 120)->nullable();
            $table->string('certificate_path')->nullable();
            $table->boolean('verified')->default(false);
            $table->timestamps();
        });

        Schema::create('separations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->string('type', 32)->comment('resignation|termination|retirement|deceased');
            $table->date('effective_date');
            $table->text('reason')->nullable();
            $table->string('clearance_status', 32)->default('pending');
            $table->json('clearance_checklist')->nullable();
            $table->decimal('final_settlement_amount', 12, 2)->nullable();
            $table->date('final_settlement_date')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreign('linked_employee_id')->references('id')->on('employees')->nullOnDelete();
        });

        Schema::table('departments', function (Blueprint $table) {
            // Now we can add the head_user_id safely as a soft FK already, no change needed.
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['linked_employee_id']);
        });
        Schema::dropIfExists('separations');
        Schema::dropIfExists('employee_qualifications');
        Schema::dropIfExists('employee_documents');
        Schema::dropIfExists('employee_contracts');
        Schema::dropIfExists('employees');
    }
};
