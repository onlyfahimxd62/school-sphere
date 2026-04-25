<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_heads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('name_bn')->nullable();
            $table->string('category', 32)->default('tuition')
                ->comment('tuition|admission|exam|transport|hostel|library|misc|fine|other');
            $table->boolean('is_recurring')->default(true);
            $table->string('recurrence', 16)->default('monthly')
                ->comment('monthly|quarterly|yearly|one_time|admission|exam_based');
            $table->boolean('is_taxable')->default(false);
            $table->decimal('tax_rate', 6, 4)->default(0);
            $table->boolean('allow_partial')->default(true);
            $table->boolean('allow_waiver')->default(true);
            $table->string('gl_account_code', 32)->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->foreignId('academic_year_id')->constrained();
            $table->foreignId('class_id')->nullable()->constrained('classes');
            $table->foreignId('section_id')->nullable()->constrained();
            $table->string('name');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('fee_structure_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_structure_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')->constrained();
            $table->decimal('amount', 12, 2);
            $table->json('schedule')->nullable()->comment('Months/dates this head applies');
            $table->integer('due_day')->default(10)->comment('Day of month payment is due');
            $table->decimal('late_fee_amount', 10, 2)->default(0);
            $table->integer('late_fee_after_days')->default(0);
            $table->decimal('late_fee_max', 10, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('scholarships', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 32);
            $table->string('name');
            $table->string('type', 16)->default('percent')->comment('percent|amount');
            $table->decimal('value', 12, 2);
            $table->json('applicable_heads')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('student_fee_assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('fee_structure_id')->constrained();
            $table->foreignId('scholarship_id')->nullable()->constrained();
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('fee_bills', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->string('bill_no', 40);
            $table->integer('period_year');
            $table->integer('period_month')->nullable();
            $table->date('issue_date');
            $table->date('due_date');
            $table->decimal('subtotal', 12, 2)->default(0);
            $table->decimal('discount_amount', 12, 2)->default(0);
            $table->decimal('tax_amount', 12, 2)->default(0);
            $table->decimal('late_fee', 12, 2)->default(0);
            $table->decimal('total_amount', 12, 2)->default(0);
            $table->decimal('paid_amount', 12, 2)->default(0);
            $table->decimal('balance', 12, 2)->default(0);
            $table->string('status', 32)->default('open')
                ->comment('draft|open|partial|paid|overdue|void');
            $table->boolean('late_fee_applied')->default(false);
            $table->json('meta')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users');
            $table->timestamp('generated_at')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'bill_no']);
            $table->unique(['student_id', 'period_year', 'period_month'], 'fb_student_period_unique');
            $table->index(['tenant_id', 'status', 'due_date']);
        });

        Schema::create('fee_bill_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_bill_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_head_id')->constrained();
            $table->string('description');
            $table->decimal('amount', 12, 2);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('tax', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->decimal('paid', 12, 2)->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->string('receipt_no', 40);
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->string('method', 32)->comment('cash|cheque|card|online|bkash|nagad|rocket|sslcommerz|stripe|bank_transfer');
            $table->string('gateway', 32)->nullable();
            $table->string('gateway_txn_id')->nullable();
            $table->string('cheque_no', 40)->nullable();
            $table->date('cheque_date')->nullable();
            $table->string('cheque_bank')->nullable();
            $table->string('status', 32)->default('success')
                ->comment('pending|success|failed|refunded|partially_refunded|reversed');
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'receipt_no']);
            $table->index(['tenant_id', 'paid_at']);
            $table->index(['gateway', 'gateway_txn_id'], 'fp_gateway_idx');
        });

        Schema::create('fee_payment_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_payment_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_bill_id')->constrained();
            $table->foreignId('fee_bill_item_id')->nullable()->constrained();
            $table->decimal('allocated_amount', 12, 2);
            $table->timestamps();
        });

        Schema::create('fee_waivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_bill_id')->nullable()->constrained();
            $table->foreignId('student_id')->constrained();
            $table->decimal('amount', 12, 2);
            $table->string('reason', 255);
            $table->string('status', 32)->default('pending')
                ->comment('pending|approved|rejected');
            $table->foreignId('requested_by')->nullable()->constrained('users');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
        });

        Schema::create('fee_refunds', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_payment_id')->constrained();
            $table->decimal('amount', 12, 2);
            $table->string('reason', 255);
            $table->string('status', 32)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('refunded_at')->nullable();
            $table->json('gateway_response')->nullable();
            $table->timestamps();
        });

        Schema::create('cheque_clearings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_payment_id')->constrained();
            $table->date('cleared_on')->nullable();
            $table->string('status', 32)->default('pending')
                ->comment('pending|cleared|bounced|cancelled');
            $table->text('remark')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('fee_reminders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('fee_bill_id')->nullable()->constrained();
            $table->string('channel', 16)->default('sms');
            $table->string('escalation_level', 16)->default('gentle')
                ->comment('gentle|firm|final');
            $table->text('message')->nullable();
            $table->string('status', 32)->default('queued');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_reminders');
        Schema::dropIfExists('cheque_clearings');
        Schema::dropIfExists('fee_refunds');
        Schema::dropIfExists('fee_waivers');
        Schema::dropIfExists('fee_payment_allocations');
        Schema::dropIfExists('fee_payments');
        Schema::dropIfExists('fee_bill_items');
        Schema::dropIfExists('fee_bills');
        Schema::dropIfExists('student_fee_assignments');
        Schema::dropIfExists('scholarships');
        Schema::dropIfExists('fee_structure_items');
        Schema::dropIfExists('fee_structures');
        Schema::dropIfExists('fee_heads');
    }
};
