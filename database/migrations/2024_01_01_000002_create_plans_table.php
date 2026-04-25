<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name');
            $table->string('billing_cycle', 16)->default('monthly')
                ->comment('monthly|yearly|lifetime|custom');
            $table->decimal('price', 12, 2)->default(0);
            $table->char('currency', 3)->default('BDT');
            $table->integer('trial_days')->default(0);
            $table->integer('max_students')->nullable();
            $table->integer('max_staff')->nullable();
            $table->integer('max_branches')->nullable();
            $table->integer('included_sms')->default(0);
            $table->bigInteger('included_storage_mb')->default(0);
            $table->boolean('mobile_app')->default(false);
            $table->boolean('white_label')->default(false);
            $table->boolean('custom_domain')->default(false);
            $table->boolean('priority_support')->default(false);
            $table->json('features')->nullable()
                ->comment('Granular feature flag map for fine-grained gating');
            $table->boolean('is_public')->default(true);
            $table->boolean('is_deprecated')->default(false);
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('plan_features', function (Blueprint $table) {
            $table->id();
            $table->foreignId('plan_id')->constrained()->cascadeOnDelete();
            $table->string('feature_key', 80);
            $table->string('value', 120)->nullable();
            $table->timestamps();
            $table->unique(['plan_id', 'feature_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('plan_features');
        Schema::dropIfExists('plans');
    }
};
