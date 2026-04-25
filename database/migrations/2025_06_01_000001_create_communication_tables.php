<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('comm_channels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16)->comment('sms|email|push|in_app|whatsapp');
            $table->string('driver', 32)->comment('sslwireless|bulksmsbd|smtp|ses|mailgun|fcm|log');
            $table->string('label')->nullable();
            $table->boolean('is_default')->default(false);
            $table->boolean('is_active')->default(true);
            $table->integer('priority')->default(100);
            $table->json('config')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'type', 'driver']);
        });

        Schema::create('comm_credentials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comm_channel_id')->constrained()->cascadeOnDelete();
            $table->string('key_name', 64);
            $table->text('value_encrypted');
            $table->timestamps();
            $table->unique(['comm_channel_id', 'key_name']);
        });

        Schema::create('comm_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('code', 64);
            $table->string('name');
            $table->string('type', 16)->comment('sms|email|push|in_app');
            $table->string('locale', 8)->default('en');
            $table->string('subject', 255)->nullable();
            $table->text('body');
            $table->json('variables')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code', 'locale'], 'comm_tmpl_unique');
        });

        Schema::create('comm_template_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comm_template_id')->constrained()->cascadeOnDelete();
            $table->integer('version');
            $table->string('subject', 255)->nullable();
            $table->text('body');
            $table->foreignId('updated_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('comm_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('type', 16)->comment('sms|email|push|in_app');
            $table->string('subject', 255)->nullable();
            $table->text('body');
            $table->foreignId('template_id')->nullable()->constrained('comm_templates');
            $table->json('audience')->nullable()->comment('Segment definition');
            $table->timestamp('scheduled_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->string('status', 16)->default('draft')
                ->comment('draft|queued|sending|completed|failed|cancelled');
            $table->integer('total')->default(0);
            $table->integer('sent')->default(0);
            $table->integer('failed')->default(0);
            $table->integer('opened')->default(0);
            $table->integer('clicked')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('comm_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('comm_broadcast_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('to_address', 190);
            $table->string('to_name', 150)->nullable();
            $table->json('variables')->nullable();
            $table->string('status', 16)->default('queued');
            $table->text('error')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('opened_at')->nullable();
            $table->timestamp('clicked_at')->nullable();
            $table->timestamps();
            $table->index(['comm_broadcast_id', 'status']);
        });

        Schema::create('comm_delivery_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('comm_recipient_id')->nullable()->constrained();
            $table->string('type', 16);
            $table->string('driver', 32);
            $table->string('to_address', 190);
            $table->string('status', 16);
            $table->text('error')->nullable();
            $table->json('payload')->nullable();
            $table->json('response')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status', 'created_at'], 'comm_log_status_idx');
        });

        Schema::create('sms_quotas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->integer('period_year');
            $table->integer('period_month');
            $table->integer('plan_quota')->default(0);
            $table->integer('topup_quota')->default(0);
            $table->integer('used')->default(0);
            $table->timestamps();
            $table->unique(['tenant_id', 'period_year', 'period_month'], 'sms_quota_unique');
        });

        Schema::create('sms_topups', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->integer('quantity');
            $table->decimal('amount_paid', 12, 2);
            $table->char('currency', 3)->default('BDT');
            $table->string('status', 16)->default('pending');
            $table->foreignId('saas_payment_id')->nullable()->constrained('saas_payments');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sms_topups');
        Schema::dropIfExists('sms_quotas');
        Schema::dropIfExists('comm_delivery_logs');
        Schema::dropIfExists('comm_recipients');
        Schema::dropIfExists('comm_broadcasts');
        Schema::dropIfExists('comm_template_versions');
        Schema::dropIfExists('comm_templates');
        Schema::dropIfExists('comm_credentials');
        Schema::dropIfExists('comm_channels');
    }
};
