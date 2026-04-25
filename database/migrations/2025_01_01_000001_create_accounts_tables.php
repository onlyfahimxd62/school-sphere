<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chart_of_accounts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->foreignId('parent_id')->nullable()->constrained('chart_of_accounts')->nullOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('type', 16)
                ->comment('asset|liability|equity|income|expense');
            $table->string('subtype', 32)->nullable()
                ->comment('current_asset|fixed_asset|current_liability|long_term_liability|operating_income|cost_of_sales|operating_expense|other_income|other_expense');
            $table->boolean('is_control')->default(false);
            $table->boolean('is_bank')->default(false);
            $table->boolean('is_active')->default(true);
            $table->decimal('opening_balance', 14, 2)->default(0);
            $table->string('opening_balance_type', 8)->default('debit');
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
            $table->index(['tenant_id', 'type']);
        });

        Schema::create('vouchers', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->string('voucher_no', 40);
            $table->string('voucher_type', 16)
                ->comment('journal|payment|receipt|contra|debit_note|credit_note');
            $table->date('voucher_date');
            $table->string('reference', 120)->nullable();
            $table->text('narration')->nullable();
            $table->decimal('total_debit', 14, 2)->default(0);
            $table->decimal('total_credit', 14, 2)->default(0);
            $table->string('status', 32)->default('draft')
                ->comment('draft|pending_approval|approved|posted|void');
            $table->boolean('auto_generated')->default(false);
            $table->string('source_type', 64)->nullable()->comment('e.g. fee_payment|payslip');
            $table->unsignedBigInteger('source_id')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->foreignId('posted_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('posted_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'voucher_no']);
            $table->index(['tenant_id', 'voucher_date']);
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('voucher_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voucher_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('chart_of_accounts');
            $table->decimal('debit', 14, 2)->default(0);
            $table->decimal('credit', 14, 2)->default(0);
            $table->string('description', 255)->nullable();
            $table->string('reference', 64)->nullable();
            $table->json('meta')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->index(['account_id', 'voucher_id']);
        });

        Schema::create('period_closures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('status', 16)->default('open')
                ->comment('open|closing|closed|reopened');
            $table->foreignId('closed_by')->nullable()->constrained('users');
            $table->timestamp('closed_at')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'branch_id', 'period_start', 'period_end'], 'pc_unique');
        });

        Schema::create('budgets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->foreignId('academic_year_id')->nullable()->constrained();
            $table->foreignId('department_id')->nullable()->constrained();
            $table->string('name');
            $table->date('starts_on');
            $table->date('ends_on');
            $table->string('status', 16)->default('draft')
                ->comment('draft|approved|active|closed');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('budget_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('budget_id')->constrained()->cascadeOnDelete();
            $table->foreignId('account_id')->constrained('chart_of_accounts');
            $table->decimal('budgeted_amount', 14, 2);
            $table->decimal('actual_amount', 14, 2)->default(0);
            $table->json('monthly_breakdown')->nullable();
            $table->timestamps();
        });

        Schema::create('tax_rates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->decimal('rate', 6, 4);
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tax_rates');
        Schema::dropIfExists('budget_lines');
        Schema::dropIfExists('budgets');
        Schema::dropIfExists('period_closures');
        Schema::dropIfExists('voucher_lines');
        Schema::dropIfExists('vouchers');
        Schema::dropIfExists('chart_of_accounts');
    }
};
