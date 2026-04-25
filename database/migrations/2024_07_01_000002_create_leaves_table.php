<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leave_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name', 64);
            $table->string('name_bn', 96)->nullable();
            $table->boolean('is_paid')->default(true);
            $table->integer('annual_quota')->default(0);
            $table->integer('max_per_application')->nullable();
            $table->integer('min_notice_days')->default(0);
            $table->boolean('requires_attachment')->default(false);
            $table->boolean('allow_half_day')->default(true);
            $table->boolean('carry_forward')->default(false);
            $table->integer('max_carry_forward')->default(0);
            $table->json('applicable_to')->nullable()->comment('Array of role codes');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('leave_balances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained();
            $table->integer('year');
            $table->decimal('allocated', 6, 2)->default(0);
            $table->decimal('used', 6, 2)->default(0);
            $table->decimal('carried_forward', 6, 2)->default(0);
            $table->decimal('balance', 6, 2)->default(0);
            $table->timestamps();
            $table->unique(['employee_id', 'leave_type_id', 'year'], 'lb_unique');
        });

        Schema::create('leave_applications', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->nullable()->constrained()->cascadeOnDelete();
            $table->foreignId('leave_type_id')->constrained();
            $table->date('starts_on');
            $table->date('ends_on');
            $table->boolean('half_day')->default(false);
            $table->string('half_day_session', 8)->nullable();
            $table->decimal('total_days', 6, 2);
            $table->text('reason');
            $table->string('attachment_path')->nullable();
            $table->string('emergency_contact', 32)->nullable();
            $table->string('status', 32)->default('pending')
                ->comment('pending|l1_approved|approved|rejected|cancelled|withdrawn');
            $table->foreignId('applied_by')->nullable()->constrained('users');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
            $table->index(['employee_id', 'starts_on']);
        });

        Schema::create('leave_approvals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('leave_application_id')->constrained()->cascadeOnDelete();
            $table->integer('level');
            $table->foreignId('approver_user_id')->constrained('users');
            $table->string('action', 32)->default('pending')
                ->comment('pending|approved|rejected');
            $table->text('comments')->nullable();
            $table->timestamp('acted_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('leave_approvals');
        Schema::dropIfExists('leave_applications');
        Schema::dropIfExists('leave_balances');
        Schema::dropIfExists('leave_types');
    }
};
