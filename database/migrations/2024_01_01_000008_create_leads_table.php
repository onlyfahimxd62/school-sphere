<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email');
            $table->string('phone', 32)->nullable();
            $table->string('school_name')->nullable();
            $table->integer('estimated_students')->nullable();
            $table->string('country', 2)->default('BD');
            $table->string('source', 64)->nullable()->comment('utm_source or channel');
            $table->string('utm_medium', 64)->nullable();
            $table->string('utm_campaign', 64)->nullable();
            $table->string('referrer')->nullable();
            $table->integer('score')->default(0);
            $table->string('status', 32)->default('new')
                ->comment('new|contacted|demo_scheduled|qualified|converted|lost');
            $table->foreignId('owner_user_id')->nullable()->constrained('users');
            $table->foreignId('converted_tenant_id')->nullable()->constrained('tenants');
            $table->timestamp('converted_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['status', 'created_at']);
        });

        Schema::create('lead_activities', function (Blueprint $table) {
            $table->id();
            $table->foreignId('lead_id')->constrained()->cascadeOnDelete();
            $table->string('type', 32)->comment('note|call|email|demo|other');
            $table->text('content')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->timestamp('happened_at')->nullable();
            $table->timestamps();
        });

        Schema::create('partners', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 32)->nullable();
            $table->string('referral_code', 16)->unique();
            $table->decimal('commission_rate', 6, 4)->default(0.10);
            $table->boolean('is_active')->default(true);
            $table->json('meta')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('partners');
        Schema::dropIfExists('lead_activities');
        Schema::dropIfExists('leads');
    }
};
