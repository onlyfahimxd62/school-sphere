<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('plan_id')->constrained();
            $table->string('status', 32)->default('active')
                ->comment('active|past_due|paused|canceled|terminated');
            $table->string('billing_cycle', 16)->default('monthly');
            $table->timestamp('current_period_starts_at')->nullable();
            $table->timestamp('current_period_ends_at')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->timestamp('canceled_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->boolean('cancel_at_period_end')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('subscription_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('item_type', 32)->comment('plan|addon|sms_pack|storage|custom');
            $table->string('item_code', 64);
            $table->integer('quantity')->default(1);
            $table->decimal('unit_price', 12, 2)->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('subscription_usage', function (Blueprint $table) {
            $table->id();
            $table->foreignId('subscription_id')->constrained()->cascadeOnDelete();
            $table->string('metric', 64)->comment('students|staff|sms|storage_mb|api_calls');
            $table->bigInteger('value')->default(0);
            $table->date('period_date');
            $table->timestamps();
            $table->unique(['subscription_id', 'metric', 'period_date'], 'sub_usage_unique');
        });

        Schema::create('dunning_states', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscription_id')->constrained();
            $table->string('state', 32)->default('current')
                ->comment('current|grace|past_due|suspended|terminated');
            $table->integer('attempt_count')->default(0);
            $table->timestamp('next_attempt_at')->nullable();
            $table->timestamp('grace_ends_at')->nullable();
            $table->json('history')->nullable();
            $table->timestamps();
            $table->unique('subscription_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dunning_states');
        Schema::dropIfExists('subscription_usage');
        Schema::dropIfExists('subscription_items');
        Schema::dropIfExists('subscriptions');
    }
};
