<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->string('name', 150);
            $table->string('phone', 32)->nullable();
            $table->string('nid', 24)->nullable();
            $table->string('purpose', 255);
            $table->string('to_meet', 150)->nullable();
            $table->foreignId('host_user_id')->nullable()->constrained('users');
            $table->dateTime('entered_at');
            $table->dateTime('exited_at')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('is_blocklisted')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'entered_at']);
        });

        Schema::create('complaints', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('subject');
            $table->text('description');
            $table->string('category', 64)->nullable();
            $table->morphs('complainant');
            $table->string('priority', 16)->default('normal');
            $table->string('status', 16)->default('open');
            $table->foreignId('assigned_to')->nullable()->constrained('users');
            $table->timestamp('resolved_at')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamps();
        });

        Schema::create('call_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('caller_name')->nullable();
            $table->string('caller_phone', 32);
            $table->string('to_meet', 150)->nullable();
            $table->text('purpose')->nullable();
            $table->string('direction', 16)->default('incoming');
            $table->dateTime('happened_at');
            $table->timestamps();
        });

        Schema::create('postals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('direction', 16)->comment('in|out');
            $table->string('reference_no', 64)->nullable();
            $table->string('sender')->nullable();
            $table->string('recipient')->nullable();
            $table->text('contents')->nullable();
            $table->string('courier', 64)->nullable();
            $table->date('on_date');
            $table->timestamps();
        });

        Schema::create('lost_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->string('found_location', 255)->nullable();
            $table->date('found_on');
            $table->morphs('claimed_by_subject');
            $table->date('claimed_on')->nullable();
            $table->string('status', 16)->default('open');
            $table->string('photo_path')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lost_items');
        Schema::dropIfExists('postals');
        Schema::dropIfExists('call_logs');
        Schema::dropIfExists('complaints');
        Schema::dropIfExists('visitors');
    }
};
