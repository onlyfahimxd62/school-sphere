<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vehicles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->string('registration_no', 32);
            $table->string('type', 32)->default('bus');
            $table->string('model', 64)->nullable();
            $table->integer('capacity');
            $table->date('fitness_until')->nullable();
            $table->date('insurance_until')->nullable();
            $table->date('tax_until')->nullable();
            $table->string('status', 16)->default('active')
                ->comment('active|maintenance|retired');
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->unique(['tenant_id', 'registration_no']);
        });

        Schema::create('drivers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('employee_id')->nullable()->constrained();
            $table->string('name', 150);
            $table->string('phone', 32);
            $table->string('license_no', 32);
            $table->date('license_expires')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('vehicle_documents', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->string('category', 32);
            $table->string('document_no', 64)->nullable();
            $table->date('issued_on')->nullable();
            $table->date('expires_on')->nullable();
            $table->string('file_path')->nullable();
            $table->timestamps();
        });

        Schema::create('fuel_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained();
            $table->foreignId('driver_id')->nullable()->constrained();
            $table->date('on_date');
            $table->decimal('liters', 8, 2);
            $table->decimal('price_per_liter', 8, 2);
            $table->decimal('total', 10, 2);
            $table->integer('odometer')->nullable();
            $table->string('station')->nullable();
            $table->timestamps();
        });

        Schema::create('maintenance_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained();
            $table->date('on_date');
            $table->string('category', 64);
            $table->text('description')->nullable();
            $table->decimal('cost', 12, 2)->default(0);
            $table->string('vendor', 120)->nullable();
            $table->integer('odometer')->nullable();
            $table->timestamps();
        });

        Schema::create('routes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('branch_id')->constrained();
            $table->string('code', 32);
            $table->string('name');
            $table->foreignId('vehicle_id')->nullable()->constrained();
            $table->foreignId('driver_id')->nullable()->constrained();
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->json('polyline')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->unique(['tenant_id', 'code']);
        });

        Schema::create('stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('landmark', 255)->nullable();
            $table->timestamps();
        });

        Schema::create('route_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('route_id')->constrained()->cascadeOnDelete();
            $table->foreignId('stop_id')->constrained();
            $table->integer('sequence');
            $table->time('eta_pickup')->nullable();
            $table->time('eta_drop')->nullable();
            $table->decimal('monthly_fee', 12, 2)->default(0);
            $table->timestamps();
            $table->unique(['route_id', 'stop_id']);
        });

        Schema::create('student_transports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained();
            $table->foreignId('route_id')->constrained();
            $table->foreignId('stop_id')->constrained();
            $table->date('starts_on');
            $table->date('ends_on')->nullable();
            $table->boolean('is_active')->default(true);
            $table->decimal('monthly_fee', 12, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('vehicle_locations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained()->cascadeOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_kmh', 5, 2)->nullable();
            $table->decimal('heading', 5, 2)->nullable();
            $table->timestamp('reported_at')->nullable();
            $table->timestamps();
            $table->index(['vehicle_id', 'reported_at']);
        });

        Schema::create('geofences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('type', 16)->default('school')->comment('school|stop|custom');
            $table->json('polygon');
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('geofence_events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->cascadeOnDelete();
            $table->foreignId('vehicle_id')->constrained();
            $table->foreignId('geofence_id')->constrained();
            $table->string('event', 16)->comment('enter|exit|speeding');
            $table->timestamp('happened_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('geofence_events');
        Schema::dropIfExists('geofences');
        Schema::dropIfExists('vehicle_locations');
        Schema::dropIfExists('student_transports');
        Schema::dropIfExists('route_stops');
        Schema::dropIfExists('stops');
        Schema::dropIfExists('routes');
        Schema::dropIfExists('maintenance_logs');
        Schema::dropIfExists('fuel_logs');
        Schema::dropIfExists('vehicle_documents');
        Schema::dropIfExists('drivers');
        Schema::dropIfExists('vehicles');
    }
};
