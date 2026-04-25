<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('time_slots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->nullable()->constrained();
            $table->string('day_of_week', 16)
                ->comment('sun|mon|tue|wed|thu|fri|sat or "all"');
            $table->integer('period_no');
            $table->string('label', 64)->nullable();
            $table->time('start_time');
            $table->time('end_time');
            $table->string('type', 16)->default('class')
                ->comment('class|break|prayer|lunch|assembly|activity');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['tenant_id', 'day_of_week', 'period_no']);
        });

        Schema::create('routines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->foreignId('class_id')->constrained('classes');
            $table->foreignId('section_id')->constrained();
            $table->foreignId('academic_year_id')->constrained();
            $table->foreignId('term_id')->nullable()->constrained();
            $table->string('name')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users');
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
            $table->unique(['section_id', 'academic_year_id', 'term_id'], 'routine_section_unique');
        });

        Schema::create('routine_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('routine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('time_slot_id')->constrained();
            $table->foreignId('subject_id')->nullable()->constrained();
            $table->foreignId('teacher_user_id')->nullable()->constrained('users');
            $table->string('room_no', 32)->nullable();
            $table->string('notes', 255)->nullable();
            $table->timestamps();
            $table->unique(['routine_id', 'time_slot_id'], 're_slot_unique');
        });

        Schema::create('substitutions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('routine_entry_id')->constrained();
            $table->date('on_date');
            $table->foreignId('original_teacher_user_id')->constrained('users');
            $table->foreignId('substitute_teacher_user_id')->constrained('users');
            $table->string('reason', 255)->nullable();
            $table->string('status', 32)->default('pending')
                ->comment('pending|confirmed|completed|cancelled');
            $table->foreignId('arranged_by')->nullable()->constrained('users');
            $table->timestamps();
            $table->unique(['routine_entry_id', 'on_date'], 'sub_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('substitutions');
        Schema::dropIfExists('routine_entries');
        Schema::dropIfExists('routines');
        Schema::dropIfExists('time_slots');
    }
};
