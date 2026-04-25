<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('support_tickets', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('number', 24)->unique();
            $table->string('subject');
            $table->string('priority', 16)->default('normal')
                ->comment('low|normal|high|urgent');
            $table->string('status', 32)->default('open')
                ->comment('open|pending|on_hold|resolved|closed');
            $table->string('category', 64)->nullable();
            $table->foreignId('opened_by')->nullable()->constrained('users');
            $table->foreignId('assigned_to')->nullable()->constrained('users');
            $table->timestamp('first_response_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamp('closed_at')->nullable();
            $table->timestamp('sla_due_at')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('support_messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('ticket_id')->constrained('support_tickets')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->boolean('is_internal_note')->default(false);
            $table->text('body');
            $table->json('attachments')->nullable();
            $table->timestamps();
        });

        Schema::create('impersonation_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('impersonator_user_id')->constrained('users');
            $table->foreignId('tenant_id')->constrained();
            $table->foreignId('impersonated_user_id')->nullable()->constrained('users');
            $table->boolean('read_only')->default(true);
            $table->string('reason', 255)->nullable();
            $table->ipAddress('ip')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'started_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('impersonation_sessions');
        Schema::dropIfExists('support_messages');
        Schema::dropIfExists('support_tickets');
    }
};
