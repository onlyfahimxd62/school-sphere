<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenant_settings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('group', 64)->index();
            $table->string('key', 120);
            $table->text('value')->nullable();
            $table->string('type', 16)->default('string')->comment('string|int|bool|json|encrypted');
            $table->boolean('is_public')->default(false);
            $table->timestamps();
            $table->unique(['tenant_id', 'group', 'key'], 'ts_unique');
        });

        Schema::create('brand_assets', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('kind', 32)->comment('logo|favicon|hero|app_icon|email_header');
            $table->string('file_path');
            $table->string('mime', 64)->nullable();
            $table->integer('width')->nullable();
            $table->integer('height')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('event_code', 64);
            $table->boolean('email')->default(true);
            $table->boolean('sms')->default(false);
            $table->boolean('push')->default(true);
            $table->boolean('in_app')->default(true);
            $table->timestamps();
            $table->unique(['user_id', 'event_code'], 'np_unique');
        });

        Schema::create('app_versions', function (Blueprint $table) {
            $table->id();
            $table->string('platform', 16)->comment('android|ios|web');
            $table->string('version', 32);
            $table->integer('build_number');
            $table->boolean('is_force_update')->default(false);
            $table->boolean('is_recommended_update')->default(false);
            $table->text('release_notes')->nullable();
            $table->timestamps();
            $table->unique(['platform', 'version', 'build_number'], 'av_unique');
        });

        Schema::create('export_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('scope', 64)->comment('full_tenant|user|student|module');
            $table->json('parameters')->nullable();
            $table->string('status', 16)->default('queued');
            $table->string('file_path')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamps();
        });

        Schema::create('deletion_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('requested_by')->constrained('users');
            $table->string('scope', 64);
            $table->json('parameters')->nullable();
            $table->string('status', 16)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('executed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('legal_holds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('reason', 255);
            $table->json('scope')->nullable();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->foreignId('placed_by')->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legal_holds');
        Schema::dropIfExists('deletion_requests');
        Schema::dropIfExists('export_requests');
        Schema::dropIfExists('app_versions');
        Schema::dropIfExists('notification_preferences');
        Schema::dropIfExists('brand_assets');
        Schema::dropIfExists('tenant_settings');
    }
};
