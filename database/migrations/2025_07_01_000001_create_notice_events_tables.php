<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notices', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->string('title');
            $table->string('title_bn')->nullable();
            $table->text('body');
            $table->text('body_bn')->nullable();
            $table->string('audience', 32)->default('all')
                ->comment('all|staff|teachers|students|parents|class|section|role|custom');
            $table->json('audience_filter')->nullable();
            $table->boolean('is_pinned')->default(false);
            $table->boolean('require_acknowledge')->default(false);
            $table->date('publish_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->boolean('is_published')->default(false);
            $table->json('attachments')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->foreignId('published_by')->nullable()->constrained('users');
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'is_published', 'publish_on'], 'notices_published_idx');
        });

        Schema::create('notice_acknowledgements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('notice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->timestamp('acknowledged_at')->nullable();
            $table->timestamps();
            $table->unique(['notice_id', 'user_id']);
        });

        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('category', 32)->nullable()->comment('academic|cultural|sports|holiday|exam|meeting');
            $table->dateTime('starts_at');
            $table->dateTime('ends_at');
            $table->string('venue')->nullable();
            $table->string('audience', 32)->default('all');
            $table->json('audience_filter')->nullable();
            $table->boolean('rsvp_enabled')->default(false);
            $table->integer('rsvp_capacity')->nullable();
            $table->boolean('is_paid')->default(false);
            $table->decimal('ticket_price', 12, 2)->default(0);
            $table->boolean('is_published')->default(false);
            $table->string('cover_image_path')->nullable();
            $table->boolean('is_recurring')->default(false);
            $table->string('recurrence_rule', 255)->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->index(['tenant_id', 'starts_at']);
        });

        Schema::create('event_rsvps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained();
            $table->string('attendee_name', 150);
            $table->string('attendee_email', 190)->nullable();
            $table->string('attendee_phone', 32)->nullable();
            $table->integer('guests')->default(0);
            $table->string('status', 16)->default('confirmed');
            $table->json('meta')->nullable();
            $table->timestamps();
        });

        Schema::create('event_galleries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('event_id')->constrained()->cascadeOnDelete();
            $table->string('file_path');
            $table->string('caption')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('event_galleries');
        Schema::dropIfExists('event_rsvps');
        Schema::dropIfExists('events');
        Schema::dropIfExists('notice_acknowledgements');
        Schema::dropIfExists('notices');
    }
};
