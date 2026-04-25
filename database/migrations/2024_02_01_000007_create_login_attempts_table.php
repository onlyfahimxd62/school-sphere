<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('login_attempts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->nullable()->constrained();
            $table->string('email', 190);
            $table->ipAddress('ip')->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->boolean('succeeded')->default(false);
            $table->string('failure_reason', 64)->nullable();
            $table->string('country', 2)->nullable();
            $table->timestamp('attempted_at')->nullable();
            $table->timestamps();
            $table->index(['email', 'attempted_at']);
            $table->index(['ip', 'attempted_at']);
        });

        Schema::create('password_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('password_hash');
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('password_history');
        Schema::dropIfExists('login_attempts');
    }
};
