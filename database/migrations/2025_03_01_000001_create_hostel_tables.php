<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hostel_buildings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->string('code', 32);
            $table->string('name');
            $table->string('gender', 8)->comment('male|female|mixed');
            $table->integer('floors')->default(1);
            $table->foreignId('warden_user_id')->nullable()->constrained('users');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('hostel_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_building_id')->constrained()->cascadeOnDelete();
            $table->string('room_no', 16);
            $table->integer('floor')->default(0);
            $table->string('type', 16)->default('shared')
                ->comment('single|double|triple|shared|dormitory');
            $table->boolean('has_ac')->default(false);
            $table->boolean('has_attached_bath')->default(false);
            $table->integer('capacity')->default(2);
            $table->decimal('monthly_fee', 12, 2)->default(0);
            $table->string('status', 16)->default('available')
                ->comment('available|full|under_repair|reserved');
            $table->timestamps();
            $table->unique(['hostel_building_id', 'room_no']);
        });

        Schema::create('hostel_beds', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_room_id')->constrained()->cascadeOnDelete();
            $table->string('bed_no', 16);
            $table->string('status', 16)->default('available');
            $table->timestamps();
            $table->unique(['hostel_room_id', 'bed_no']);
        });

        Schema::create('hostel_allocations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_bed_id')->constrained();
            $table->foreignId('student_id')->constrained();
            $table->date('allocated_on');
            $table->date('vacated_on')->nullable();
            $table->string('status', 16)->default('active');
            $table->decimal('monthly_fee', 12, 2)->default(0);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->index(['tenant_id', 'status']);
        });

        Schema::create('hostel_waitlist', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('hostel_building_id')->nullable()->constrained();
            $table->string('preference', 16)->nullable();
            $table->date('requested_on');
            $table->string('status', 16)->default('waiting');
            $table->timestamps();
        });

        Schema::create('room_damages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_room_id')->constrained();
            $table->foreignId('reported_by_user_id')->nullable()->constrained('users');
            $table->text('description');
            $table->decimal('repair_cost', 10, 2)->default(0);
            $table->string('status', 16)->default('reported');
            $table->timestamps();
        });

        Schema::create('hostel_visitors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->string('visitor_name', 150);
            $table->string('relation', 32)->nullable();
            $table->string('phone', 32)->nullable();
            $table->string('nid', 24)->nullable();
            $table->dateTime('entered_at');
            $table->dateTime('exited_at')->nullable();
            $table->string('purpose', 255)->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('parent_notified')->default(false);
            $table->timestamps();
        });

        Schema::create('hostel_leaves', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->date('leaves_on');
            $table->date('returns_on');
            $table->string('reason', 255);
            $table->string('parent_otp_status', 16)->default('pending');
            $table->string('status', 16)->default('pending');
            $table->foreignId('approved_by')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('mess_menus', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('hostel_building_id')->constrained();
            $table->string('day_of_week', 16);
            $table->string('meal_type', 16)->comment('breakfast|lunch|snacks|dinner');
            $table->text('items');
            $table->json('allergens')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('mess_attendance', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->date('on_date');
            $table->string('meal_type', 16);
            $table->boolean('attended')->default(true);
            $table->timestamps();
            $table->unique(['student_id', 'on_date', 'meal_type'], 'mess_att_unique');
        });

        Schema::create('mess_vendors', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('phone', 32);
            $table->text('address')->nullable();
            $table->string('contract_no', 64)->nullable();
            $table->date('contract_start')->nullable();
            $table->date('contract_end')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mess_vendors');
        Schema::dropIfExists('mess_attendance');
        Schema::dropIfExists('mess_menus');
        Schema::dropIfExists('hostel_leaves');
        Schema::dropIfExists('hostel_visitors');
        Schema::dropIfExists('room_damages');
        Schema::dropIfExists('hostel_waitlist');
        Schema::dropIfExists('hostel_allocations');
        Schema::dropIfExists('hostel_beds');
        Schema::dropIfExists('hostel_rooms');
        Schema::dropIfExists('hostel_buildings');
    }
};
