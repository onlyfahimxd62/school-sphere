<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->ulid('ulid')->unique();
            $table->foreignId('tenant_id')->nullable()->constrained()->cascadeOnDelete()
                ->comment('NULL only for super-admin tenant');
            $table->string('name', 150);
            $table->string('email', 190);
            $table->timestamp('email_verified_at')->nullable();
            $table->string('phone', 32)->nullable();
            $table->timestamp('phone_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->string('locale', 8)->nullable();
            $table->string('timezone', 64)->nullable();
            $table->string('avatar_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('locked_until')->nullable();
            $table->unsignedSmallInteger('failed_login_count')->default(0);
            $table->timestamp('password_changed_at')->nullable();
            $table->timestamp('last_login_at')->nullable();
            $table->ipAddress('last_login_ip')->nullable();
            $table->string('user_type', 32)->default('staff')
                ->comment('saas|staff|teacher|student|parent|applicant');
            $table->unsignedBigInteger('linked_student_id')->nullable();
            $table->unsignedBigInteger('linked_employee_id')->nullable();
            $table->unsignedBigInteger('linked_parent_id')->nullable();
            $table->boolean('must_change_password')->default(false);
            $table->json('meta')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->unique(['tenant_id', 'email']);
            $table->index(['tenant_id', 'user_type']);
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
