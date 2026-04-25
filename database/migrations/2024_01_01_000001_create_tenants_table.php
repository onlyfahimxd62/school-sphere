<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tenants are the central anchor of the SaaS. Every tenant-scoped row in the
 * platform carries a `tenant_id` pointing here. Super-admin tooling lives on
 * a sentinel tenant with id = 1 (seeded as "Platform"); end-customer schools
 * occupy ids >= 2.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->string('name');
            $table->string('subdomain', 63)->unique();
            $table->string('custom_domain')->nullable()->unique();
            $table->string('status', 32)->default('trial')
                ->comment('trial|active|past_due|suspended|terminated');
            $table->unsignedBigInteger('plan_id')->nullable();
            $table->timestamp('trial_ends_at')->nullable();
            $table->unsignedBigInteger('owner_user_id')->nullable();
            $table->string('timezone', 64)->default('Asia/Dhaka');
            $table->string('locale', 8)->default('bn');
            $table->char('currency', 3)->default('BDT');
            $table->string('logo_path')->nullable();
            $table->string('favicon_path')->nullable();
            $table->string('primary_color', 7)->default('#2563eb');
            $table->string('secondary_color', 7)->default('#0ea5e9');
            $table->json('feature_flags')->nullable();
            $table->json('meta')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('suspended_at')->nullable();
            $table->timestamp('terminated_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index('status');
            $table->index('plan_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};
