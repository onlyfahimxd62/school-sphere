<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('salary_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('category', 16)
                ->comment('earning|deduction|reimbursement|statutory');
            $table->string('calculation', 16)->default('fixed')
                ->comment('fixed|percent_of_basic|percent_of_gross|formula');
            $table->decimal('default_value', 12, 2)->default(0);
            $table->boolean('is_taxable')->default(true);
            $table->boolean('counts_in_basic')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('salary_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('grade', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('salary_structure_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('salary_structure_id')->constrained()->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained();
            $table->decimal('amount', 12, 2)->nullable();
            $table->decimal('percent', 6, 4)->nullable();
            $table->json('formula')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('salary_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->foreignId('salary_structure_id')->nullable()->constrained();
            $table->date('effective_from');
            $table->date('effective_to')->nullable();
            $table->decimal('basic', 12, 2);
            $table->decimal('gross', 12, 2);
            $table->json('component_overrides')->nullable();
            $table->boolean('is_current')->default(true);
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['employee_id', 'is_current']);
        });

        Schema::create('payslips', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('employee_id')->constrained();
            $table->string('payslip_no', 40);
            $table->integer('period_year');
            $table->integer('period_month');
            $table->date('working_from');
            $table->date('working_to');
            $table->integer('total_working_days')->default(0);
            $table->decimal('present_days', 6, 2)->default(0);
            $table->decimal('lwp_days', 6, 2)->default(0);
            $table->decimal('basic', 12, 2)->default(0);
            $table->decimal('gross', 12, 2)->default(0);
            $table->decimal('total_earnings', 12, 2)->default(0);
            $table->decimal('total_deductions', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('net_pay', 12, 2)->default(0);
            $table->string('status', 16)->default('draft')
                ->comment('draft|approved|released|paid|on_hold|void');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->foreignId('released_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'payslip_no']);
            $table->unique(['employee_id', 'period_year', 'period_month'], 'payslip_emp_period_unique');
        });

        Schema::create('payslip_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('payslip_id')->constrained()->cascadeOnDelete();
            $table->foreignId('salary_component_id')->constrained();
            $table->string('label');
            $table->string('category', 16);
            $table->decimal('amount', 12, 2);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('salary_advances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->decimal('amount', 12, 2);
            $table->integer('repay_months')->default(1);
            $table->decimal('repay_per_month', 12, 2);
            $table->decimal('outstanding', 12, 2);
            $table->date('granted_on');
            $table->string('reason', 255)->nullable();
            $table->string('status', 16)->default('pending')
                ->comment('pending|approved|active|cleared|cancelled');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('tax_certificates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->constrained();
            $table->integer('fiscal_year_start');
            $table->integer('fiscal_year_end');
            $table->decimal('total_gross', 14, 2);
            $table->decimal('total_tax', 14, 2);
            $table->string('file_path')->nullable();
            $table->json('breakdown')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'fiscal_year_start']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_certificates');
        Schema::dropIfExists('salary_advances');
        Schema::dropIfExists('payslip_items');
        Schema::dropIfExists('payslips');
        Schema::dropIfExists('salary_assignments');
        Schema::dropIfExists('salary_structure_components');
        Schema::dropIfExists('salary_structures');
        Schema::dropIfExists('salary_components');
    }
};
