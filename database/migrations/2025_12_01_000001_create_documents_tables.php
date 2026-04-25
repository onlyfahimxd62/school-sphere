<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('doc_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('doc_folders')->cascadeOnDelete();
            $table->string('name');
            $table->string('path', 500);
            $table->json('acl')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();
            $table->index(['tenant_id', 'path']);
        });

        Schema::create('doc_files', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('folder_id')->nullable()->constrained('doc_folders')->nullOnDelete();
            $table->string('name');
            $table->string('mime', 64);
            $table->bigInteger('size_bytes');
            $table->string('storage_path');
            $table->string('checksum_sha256', 64)->nullable();
            $table->json('acl')->nullable();
            $table->json('meta')->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('doc_versions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_file_id')->constrained()->cascadeOnDelete();
            $table->integer('version_no');
            $table->string('storage_path');
            $table->bigInteger('size_bytes');
            $table->string('checksum_sha256', 64)->nullable();
            $table->foreignId('uploaded_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('doc_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('doc_file_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique();
            $table->string('password_hash')->nullable();
            $table->dateTime('expires_at')->nullable();
            $table->integer('max_views')->nullable();
            $table->integer('view_count')->default(0);
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('saved_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('name');
            $table->string('dataset', 64)
                ->comment('Dataset key (curated query model)');
            $table->json('filters')->nullable();
            $table->json('columns')->nullable();
            $table->json('group_by')->nullable();
            $table->json('order_by')->nullable();
            $table->boolean('is_shared')->default(false);
            $table->timestamps();
        });

        Schema::create('report_schedules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saved_report_id')->constrained()->cascadeOnDelete();
            $table->string('cron_expression', 64);
            $table->json('recipients');
            $table->string('format', 16)->default('pdf');
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_run_at')->nullable();
            $table->timestamp('next_run_at')->nullable();
            $table->timestamps();
        });

        Schema::create('report_runs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('saved_report_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_id')->nullable()->constrained('report_schedules');
            $table->string('status', 16)->default('queued');
            $table->string('file_path')->nullable();
            $table->integer('row_count')->default(0);
            $table->integer('runtime_ms')->nullable();
            $table->text('error')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('mobile_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('device_id', 64);
            $table->string('platform', 16);
            $table->string('app_version', 32)->nullable();
            $table->string('device_name')->nullable();
            $table->dateTime('last_synced_at')->nullable();
            $table->timestamps();
            $table->unique(['user_id', 'device_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mobile_devices');
        Schema::dropIfExists('report_runs');
        Schema::dropIfExists('report_schedules');
        Schema::dropIfExists('saved_reports');
        Schema::dropIfExists('doc_shares');
        Schema::dropIfExists('doc_versions');
        Schema::dropIfExists('doc_files');
        Schema::dropIfExists('doc_folders');
    }
};
