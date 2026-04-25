<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saas_payments', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('invoice_id')->nullable()->constrained('saas_invoices');
            $table->string('gateway', 32)->comment('sslcommerz|bkash|nagad|rocket|stripe|manual');
            $table->string('gateway_txn_id')->nullable();
            $table->decimal('amount', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->string('status', 32)->default('pending')
                ->comment('pending|success|failed|refunded|partially_refunded');
            $table->json('gateway_response')->nullable();
            $table->string('idempotency_key')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['gateway', 'gateway_txn_id'], 'saas_pay_gateway_unique');
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('saas_payment_methods', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('gateway', 32);
            $table->string('label')->nullable();
            $table->string('last_four', 8)->nullable();
            $table->string('brand', 32)->nullable();
            $table->string('token')->nullable()->comment('Gateway saved token');
            $table->boolean('is_default')->default(false);
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saas_payment_methods');
        Schema::dropIfExists('saas_payments');
    }
};
