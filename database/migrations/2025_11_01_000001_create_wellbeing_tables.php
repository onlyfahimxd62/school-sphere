<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('medical_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->morphs('subject');
            $table->date('record_date');
            $table->text('symptoms_encrypted')->nullable();
            $table->text('diagnosis_encrypted')->nullable();
            $table->text('notes_encrypted')->nullable();
            $table->foreignId('recorded_by')->nullable()->constrained('users');
            $table->boolean('parent_visible')->default(false);
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('prescriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('medical_record_id')->constrained()->cascadeOnDelete();
            $table->string('medicine');
            $table->string('dosage', 64)->nullable();
            $table->string('frequency', 64)->nullable();
            $table->string('duration', 64)->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        Schema::create('counseling_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('counselor_user_id')->constrained('users');
            $table->dateTime('session_at');
            $table->integer('duration_minutes')->default(30);
            $table->text('notes_encrypted')->nullable();
            $table->string('mood', 32)->nullable();
            $table->boolean('parent_visible')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->timestamps();
        });

        Schema::create('behavior_incidents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->date('incident_date');
            $table->string('category', 64)->nullable();
            $table->text('description');
            $table->string('severity', 16)->default('low');
            $table->string('action_taken', 255)->nullable();
            $table->boolean('parent_notified')->default(false);
            $table->foreignId('reported_by')->nullable()->constrained('users');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('behavior_incidents');
        Schema::dropIfExists('counseling_sessions');
        Schema::dropIfExists('prescriptions');
        Schema::dropIfExists('medical_records');
    }
};
